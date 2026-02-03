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

  const proj = await contract.projects(projectId);
  let bidsCount = 0;
  try {
    const raw = await contract.getBidsCount(projectId);
    bidsCount = Number(raw ?? 0n);
  } catch {
    // ignore; older ABIs could omit helper (not expected here)
  }
  let winner = ethers.ZeroAddress;
  try {
    winner = await contract.winners(projectId);
  } catch {
    // ignore; some ABIs could omit winners getter (not expected here)
  }

  const result = {
    projectId: Number(proj?.projectId ?? projectId),
    deadline: Number(proj?.deadline ?? 0n),
    minAmount: (proj?.minAmount ?? 0n).toString(),
    maxAmount: (proj?.maxAmount ?? 0n).toString(),
    clientAddress: String(proj?.clientAddress ?? ""),
    createdAt: Number(proj?.createdAt ?? 0n),
    isOpened: Boolean(proj?.isOpened ?? false),
    isClosed: Boolean(proj?.isClosed ?? false),
    bidsCount,
    winner: String(winner ?? ethers.ZeroAddress),
  };

  process.stdout.write(JSON.stringify(result));
}

main().catch((err) => {
  process.stderr.write(err?.stack || String(err));
  process.exit(1);
});

