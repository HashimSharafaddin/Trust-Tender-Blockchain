import fs from "node:fs";
import path from "node:path";
import process from "node:process";
import { ethers } from "ethers";

function getArg(name) {
  const idx = process.argv.indexOf(`--${name}`);
  if (idx === -1) return null;
  return process.argv[idx + 1] ?? null;
}

function requireArg(name) {
  const val = getArg(name);
  if (!val) throw new Error(`Missing --${name}`);
  return val;
}

async function main() {
  const rpcUrl = requireArg("rpcUrl");
  const privateKey = requireArg("privateKey");
  const contractAddressRaw = requireArg("contractAddress");
  const abiPath = requireArg("abiPath");

  const projectId = BigInt(requireArg("projectId"));
  const clientAddressRaw = requireArg("clientAddress");
  const deadline = BigInt(requireArg("deadline"));
  const minAmount = BigInt(requireArg("minAmount"));
  const maxAmount = BigInt(requireArg("maxAmount"));
  const projectInfoHashRaw = requireArg("projectInfoHash");

  const gasLimitArg = getArg("gasLimit");
  const gasLimit = gasLimitArg ? BigInt(gasLimitArg) : null;

  // Checksum addresses (required by ethers.js v6)
  const contractAddress = ethers.getAddress(contractAddressRaw);
  const clientAddress = ethers.getAddress(clientAddressRaw);

  const absAbiPath = path.isAbsolute(abiPath)
    ? abiPath
    : path.join(process.cwd(), abiPath);

  const abiJson = fs.readFileSync(absAbiPath, "utf8");
  const abi = JSON.parse(abiJson);

  const provider = new ethers.JsonRpcProvider(rpcUrl);
  
  // Test connection first
  try {
    await provider.getBlockNumber();
  } catch (e) {
    throw new Error(`Failed to connect to RPC endpoint ${rpcUrl}: ${e.message}`);
  }

  // Time safety buffer to account for block timestamp latency
  const TIME_BUFFER_SECONDS = 30n;
  const MIN_DEADLINE_OFFSET_SECONDS = 3600n; // contract requires >= 1 hour from now

  // Pre-check deadline using latest block timestamp + buffer (fail fast with clear message)
  try {
    const latestBlockNumber = await provider.getBlockNumber();
    const latestBlock = await provider.getBlock(latestBlockNumber);
    const chainTs = BigInt(latestBlock?.timestamp ?? 0);
    if (chainTs > 0n) {
      const minRequired = chainTs + MIN_DEADLINE_OFFSET_SECONDS + TIME_BUFFER_SECONDS;
      if (deadline <= minRequired) {
        throw new Error(
          `Deadline too soon. Provide deadline > (chainNow + 1h + ${TIME_BUFFER_SECONDS}s buffer). ` +
          `chainNow=${chainTs.toString()} deadline=${deadline.toString()}`
        );
      }
    }
  } catch (e) {
    // If we can't read block timestamp, proceed; contract will enforce the rule.
  }
  
  // Get gas price directly from RPC using eth_gasPrice (bypass gas station API)
  let gasPrice = null;
  try {
    const gasPriceHex = await provider.send("eth_gasPrice", []);
    gasPrice = BigInt(gasPriceHex);
  } catch (e) {
    // Fallback: use a reasonable default gas price for Polygon (30 gwei)
    gasPrice = BigInt("30000000000");
  }
  
  const wallet = new ethers.Wallet(privateKey, provider);
  const contract = new ethers.Contract(contractAddress, abi, wallet);

  const overrides = {};
  if (gasLimit) overrides.gasLimit = gasLimit;
  if (gasPrice) overrides.gasPrice = gasPrice;

  // Submit transaction with timeout (60 seconds)
  const projectInfoHash = projectInfoHashRaw.startsWith("0x") ? projectInfoHashRaw : "0x" + projectInfoHashRaw;
  const txPromise = contract.createProject(
    projectId,
    clientAddress,
    deadline,
    minAmount,
    maxAmount,
    projectInfoHash,
    overrides
  );
  
  const timeoutPromise = new Promise((_, reject) => 
    setTimeout(() => reject(new Error("Transaction submission timeout after 60 seconds")), 60000)
  );
  
  const tx = await Promise.race([txPromise, timeoutPromise]);

  // Wait for receipt with timeout (120 seconds)
  const receiptPromise = tx.wait();
  const receiptTimeoutPromise = new Promise((_, reject) => 
    setTimeout(() => reject(new Error("Transaction receipt timeout after 120 seconds")), 120000)
  );
  
  const receipt = await Promise.race([receiptPromise, receiptTimeoutPromise]);

  const result = {
    transactionHash: tx.hash,
    blockNumber: receipt?.blockNumber ?? null,
    status: receipt?.status ?? null,
  };

  process.stdout.write(JSON.stringify(result));
}

main().catch((err) => {
  process.stderr.write(err?.stack || String(err));
  process.exit(1);
});


