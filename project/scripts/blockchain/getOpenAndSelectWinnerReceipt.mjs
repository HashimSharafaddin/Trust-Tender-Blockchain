/**
 * Verify openProjectAndSelectWinner transaction receipt.
 * Expects BOTH ProjectOpened(projectId, timestamp) AND WinnerSelected(projectId, winner, winningAmount, winningBidHash) events.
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

  const absAbiPath = path.isAbsolute(abiPath) ? abiPath : path.join(process.cwd(), abiPath);
  const abiJson = fs.readFileSync(absAbiPath, "utf8");
  const abi = JSON.parse(abiJson);

  const provider = new ethers.JsonRpcProvider(rpcUrl);
  const contractAddress = ethers.getAddress(contractAddressRaw);
  const iface = new ethers.Interface(abi);

  const receipt = await provider.getTransactionReceipt(transactionHash);
  if (!receipt || receipt.status !== 1) {
    process.stdout.write(
      JSON.stringify({
        success: false,
        reason: receipt ? "transaction_reverted" : "receipt_not_found",
      })
    );
    return;
  }

  let projectOpened = null;
  let winnerSelected = null;

  if (receipt.logs) {
    for (const log of receipt.logs) {
      if (log.address.toLowerCase() !== contractAddress.toLowerCase()) continue;
      try {
        const parsed = iface.parseLog({ topics: log.topics, data: log.data });
        if (parsed && parsed.name === "ProjectOpened") {
          const projectId = String(parsed.args.projectId ?? parsed.args[0]);
          const timestamp = parsed.args.timestamp ?? parsed.args[1];
          if (projectId !== String(expectedProjectId)) continue;
          projectOpened = {
            projectId: Number(projectId),
            timestamp: timestamp != null ? String(timestamp) : null,
          };
        }
        if (parsed && parsed.name === "WinnerSelected") {
          const projectId = String(parsed.args.projectId ?? parsed.args[0]);
          const winner = parsed.args.winner ?? parsed.args[1];
          const winningAmount = parsed.args.winningAmount ?? parsed.args[2];
          const winningBidHash = parsed.args.winningBidHash ?? parsed.args[3];
          if (projectId !== String(expectedProjectId)) continue;
          const winnerAddr = typeof winner === "string" ? winner : winner?.address ?? null;
          winnerSelected = {
            projectId: Number(projectId),
            winner: winnerAddr ? ethers.getAddress(winnerAddr) : null,
            winningAmount: winningAmount != null ? String(winningAmount) : null,
            winningBidHash: winningBidHash != null ? String(winningBidHash) : null,
          };
        }
      } catch (_) {}
    }
  }

  // Both events must be present for a valid combined transaction
  if (!projectOpened) {
    process.stdout.write(
      JSON.stringify({
        success: false,
        reason: "ProjectOpened_event_not_found",
        receiptStatus: receipt.status,
      })
    );
    return;
  }

  if (!winnerSelected) {
    process.stdout.write(
      JSON.stringify({
        success: false,
        reason: "WinnerSelected_event_not_found",
        receiptStatus: receipt.status,
      })
    );
    return;
  }

  process.stdout.write(
    JSON.stringify({
      success: true,
      projectId: projectOpened.projectId,
      timestamp: projectOpened.timestamp,
      winner: winnerSelected.winner,
      winningAmount: winnerSelected.winningAmount,
      winningBidHash: winnerSelected.winningBidHash,
      blockNumber: receipt.blockNumber,
      status: receipt.status,
    })
  );
}

main().catch((err) => {
  process.stderr.write(err?.stack || String(err));
  process.exit(1);
});
