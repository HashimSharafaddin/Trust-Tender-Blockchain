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

  const gasLimitArg = getArg("gasLimit");
  const gasLimit = gasLimitArg ? BigInt(gasLimitArg) : null;

  // Checksum contract address (required by ethers.js v6)
  const contractAddress = ethers.getAddress(contractAddressRaw);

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
  // selectWinner returns the winner address
  const txPromise = contract.selectWinner(
    projectId,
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

  // Parse the transaction receipt to get the WinnerSelected event
  let winnerAddress = null;
  let winningAmount = null;
  let winningBidHash = null;
  if (receipt && receipt.logs) {
    const contractInterface = new ethers.Interface(abi);
    for (const log of receipt.logs) {
      try {
        const parsedLog = contractInterface.parseLog(log);
        if (parsedLog && parsedLog.name === 'WinnerSelected') {
          winnerAddress = parsedLog.args.winner;
          winningAmount = parsedLog.args.winningAmount;
          winningBidHash = parsedLog.args.winningBidHash;
          break;
        }
      } catch (e) {
        // Not a matching log, continue
      }
    }
  }

  // If we couldn't parse from events, try calling the contract's winners mapping
  if (!winnerAddress) {
    try {
      winnerAddress = await contract.winners(projectId);
      // Check if it's zero address (no winner selected yet)
      if (winnerAddress === ethers.ZeroAddress) {
        winnerAddress = null;
      }
    } catch (e) {
      // Couldn't fetch winner, will be null
    }
  }

  const result = {
    transactionHash: tx.hash,
    blockNumber: receipt?.blockNumber ?? null,
    status: receipt?.status ?? null,
    winner: winnerAddress ? ethers.getAddress(winnerAddress) : null,
    // Return as strings to avoid JSON/JS number overflow
    winningAmount: winningAmount !== null && winningAmount !== undefined ? winningAmount.toString() : null,
    winningBidHash: winningBidHash ? String(winningBidHash) : null,
  };

  process.stdout.write(JSON.stringify(result));
}

main().catch((err) => {
  process.stderr.write(err?.stack || String(err));
  process.exit(1);
});
