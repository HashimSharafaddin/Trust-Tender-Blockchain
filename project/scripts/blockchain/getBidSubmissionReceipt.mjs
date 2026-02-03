/**
 * Verify a transaction receipt contains BidSubmitted(projectId, bidder, ...).
 * Used by backend to confirm bid on chain before saving to DB.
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
  const transactionHash = requireArg("transactionHash");
  const expectedProjectId = requireArg("projectId");
  const expectedBidder = getArg("bidder") ? ethers.getAddress(getArg("bidder")) : null;

  const absAbiPath = path.isAbsolute(abiPath)
    ? abiPath
    : path.join(process.cwd(), abiPath);

  const abiJson = fs.readFileSync(absAbiPath, "utf8");
  const abi = JSON.parse(abiJson);

  const provider = new ethers.JsonRpcProvider(rpcUrl);
  const contractAddress = ethers.getAddress(contractAddressRaw);
  const iface = new ethers.Interface(abi);

  const receipt = await provider.getTransactionReceipt(transactionHash);
  if (!receipt || receipt.status !== 1) {
    process.stdout.write(JSON.stringify({
      success: false,
      reason: receipt ? "transaction_reverted" : "receipt_not_found",
    }));
    return;
  }

  let found = null;
  if (receipt.logs) {
    for (const log of receipt.logs) {
      if (log.address.toLowerCase() !== contractAddress.toLowerCase()) continue;
      try {
        const parsed = iface.parseLog({
          topics: log.topics,
          data: log.data,
        });
        if (parsed && parsed.name === "BidSubmitted") {
          const projectId = String(parsed.args.projectId ?? parsed.args[0]);
          const bidder = parsed.args.bidder ?? parsed.args[1];
          const bidderAddr = typeof bidder === "string" ? bidder : bidder?.address ?? null;
          if (projectId !== String(expectedProjectId)) continue;
          if (expectedBidder && bidderAddr && ethers.getAddress(bidderAddr) !== expectedBidder) continue;
          found = {
            projectId: Number(projectId),
            bidder: bidderAddr ? ethers.getAddress(bidderAddr) : null,
            bidHash: parsed.args.bidHash ?? parsed.args[2],
            technicalHash: parsed.args.technicalHash ?? parsed.args[3],
            amount: parsed.args.amount ?? parsed.args[4],
            timestamp: parsed.args.timestamp ?? parsed.args[5],
          };
          break;
        }
      } catch (_) {}
    }
  }

  if (!found) {
    process.stdout.write(JSON.stringify({
      success: false,
      reason: "BidSubmitted_event_not_found",
      receiptStatus: receipt.status,
    }));
    return;
  }

  process.stdout.write(JSON.stringify({
    success: true,
    projectId: found.projectId,
    bidder: found.bidder,
    bidHash: found.bidHash ? String(found.bidHash) : null,
    technicalHash: found.technicalHash ? String(found.technicalHash) : null,
    amount: found.amount != null ? String(found.amount) : null,
    timestamp: found.timestamp != null ? Number(found.timestamp) : null,
    blockNumber: receipt.blockNumber,
    status: receipt.status,
  }));
}

main().catch((err) => {
  process.stderr.write(err?.stack || String(err));
  process.exit(1);
});
