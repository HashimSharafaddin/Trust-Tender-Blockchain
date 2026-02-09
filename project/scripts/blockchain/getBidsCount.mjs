/**
 * Get bids count for a project using getBidsCount(projectId).
 */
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
  const contractAddressRaw = requireArg("contractAddress");
  const abiPath = requireArg("abiPath");
  const projectId = BigInt(requireArg("projectId"));

  // Checksum contract address (required by ethers.js v6)
  const contractAddress = ethers.getAddress(contractAddressRaw);

  const absAbiPath = path.isAbsolute(abiPath)
    ? abiPath
    : path.join(process.cwd(), abiPath);

  const abiJson = fs.readFileSync(absAbiPath, "utf8");
  const abi = JSON.parse(abiJson);

  const provider = new ethers.JsonRpcProvider(rpcUrl);

  // Quick connection test
  await provider.getBlockNumber();

  const contract = new ethers.Contract(contractAddress, abi, provider);

  const bidsCount = await contract.getBidsCount(projectId);

  const result = {
    bidsCount: Number(bidsCount ?? 0n),
  };

  process.stdout.write(JSON.stringify(result));
}

main().catch((err) => {
  process.stderr.write(err?.stack || String(err));
  process.exit(1);
});
