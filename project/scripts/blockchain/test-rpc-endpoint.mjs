#!/usr/bin/env node
/**
 * Test RPC endpoint - verifies eth_getTransactionReceipt and getBlockNumber.
 * Use before adding a new RPC URL to .env (polygon-amoy.drpc.org does NOT support these methods).
 * Usage:
 *   node scripts/blockchain/test-rpc-endpoint.mjs <rpcUrl> [txHash]
 *   node scripts/blockchain/test-rpc-endpoint.mjs --list  # Test multiple Polygon Amoy endpoints
 * Example:
 *   node scripts/blockchain/test-rpc-endpoint.mjs https://rpc-amoy.polygon.technology
 */

import { ethers } from "ethers";

const TEST_TX_HASH =
  "0x5738c7356bfbceb060015eab2a3d33dfcace9cba71cfe1b97a451426ae9a563b";

const POLYGON_AMOY_RPCS = [
  "https://rpc-amoy.polygon.technology",
  "https://polygon-amoy-bor-rpc.publicnode.com",
  "https://polygon-amoy.drpc.org",
  "https://rpc.ankr.com/polygon_amoy",
];

function getArgs() {
  const args = process.argv.slice(2);
  const result = { rpcUrls: [], txHash: TEST_TX_HASH };
  if (args.includes("--list")) {
    result.rpcUrls = POLYGON_AMOY_RPCS;
    return result;
  }
  const url = args[0];
  if (url && !url.startsWith("--")) {
    result.rpcUrls = [url];
  }
  if (args[1] && args[1].startsWith("0x")) {
    result.txHash = args[1];
  }
  return result;
}

async function testRpc(rpcUrl, txHash) {
  const provider = new ethers.JsonRpcProvider(rpcUrl);
  const results = { blockNumber: null, receipt: null, error: null };

  // Test 1: getBlockNumber
  try {
    results.blockNumber = await provider.getBlockNumber();
  } catch (e) {
    results.error = e.message || String(e);
    return results;
  }

  // Test 2: eth_getTransactionReceipt (the method that was failing)
  try {
    results.receipt = await provider.getTransactionReceipt(txHash);
  } catch (e) {
    results.error = e.message || String(e);
    return results;
  }

  return results;
}

async function main() {
  const { rpcUrls, txHash } = getArgs();

  if (rpcUrls.length === 0) {
    console.log("Usage:");
    console.log("  node scripts/blockchain/test-rpc-endpoint.mjs <rpcUrl> [txHash]");
    console.log("  node scripts/blockchain/test-rpc-endpoint.mjs --list");
    console.log("\nExamples:");
    console.log("  node scripts/blockchain/test-rpc-endpoint.mjs https://rpc-amoy.polygon.technology");
    console.log("  node scripts/blockchain/test-rpc-endpoint.mjs --list");
    process.exit(1);
  }

  console.log("Testing RPC endpoints...");
  console.log("Transaction hash:", txHash);
  console.log("");

  for (const rpcUrl of rpcUrls) {
    process.stdout.write(`${rpcUrl} ... `);
    try {
      const r = await testRpc(rpcUrl, txHash);
      if (r.error) {
        console.log("FAILED");
        console.log("  Error:", r.error);
      } else {
        console.log("OK");
        console.log(`  Block number: ${r.blockNumber}`);
        console.log(`  eth_getTransactionReceipt: ${r.receipt ? "supported" : "null (tx may not exist)"}`);
      }
    } catch (e) {
      console.log("FAILED");
      console.log("  Error:", e.message || String(e));
    }
    console.log("");
  }
}

main().catch((e) => {
  console.error(e);
  process.exit(1);
});
