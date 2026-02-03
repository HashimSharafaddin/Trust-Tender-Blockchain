import { ethers } from "ethers";
import process from "node:process";

function sleep(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}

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

  const provider = new ethers.JsonRpcProvider(rpcUrl);
  
  // Fetch latest block timestamp with small retry/backoff to handle transient RPC errors.
  const MAX_RETRIES = 5;
  const BASE_DELAY_MS = 500;

  let lastErr = null;
  for (let attempt = 0; attempt < MAX_RETRIES; attempt++) {
    try {
      // Prefer a single JSON-RPC call: eth_getBlockByNumber('latest')
      const block = await provider.send("eth_getBlockByNumber", ["latest", false]);

      const tsRaw = block?.timestamp;
      const numRaw = block?.number;
      if (!tsRaw) {
        throw new Error("Failed to get block timestamp");
      }

      // JSON-RPC returns hex strings for timestamp/number
      const timestamp =
        typeof tsRaw === "string" ? parseInt(tsRaw, 16) : Number(tsRaw);
      const blockNumber =
        typeof numRaw === "string" ? parseInt(numRaw, 16) : Number(numRaw);

      if (!Number.isFinite(timestamp) || timestamp <= 0) {
        throw new Error("Invalid block timestamp received");
      }

      const result = {
        timestamp,
        blockNumber: Number.isFinite(blockNumber) ? blockNumber : null,
      };

      process.stdout.write(JSON.stringify(result));
      return;
    } catch (e) {
      lastErr = e;
      // exponential backoff with jitter
      const backoff =
        BASE_DELAY_MS * Math.pow(2, attempt) + Math.floor(Math.random() * 250);
      await sleep(backoff);
    }
  }

  throw new Error(
    `Failed to get blockchain timestamp after ${MAX_RETRIES} retries: ${lastErr?.message || String(lastErr)}`
  );
}

main().catch((err) => {
  process.stderr.write(err?.stack || String(err));
  process.exit(1);
});
