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
  const bidHashRaw = requireArg("bidHash");
  const technicalHashRaw = requireArg("technicalHash");
  const amount = BigInt(requireArg("amount"));

  const gasLimitArg = getArg("gasLimit");
  const gasLimit = gasLimitArg ? BigInt(gasLimitArg) : null;

  // Ensure hashes are bytes32 format (0x + 64 hex chars)
  let bidHash = bidHashRaw.startsWith("0x") ? bidHashRaw : "0x" + bidHashRaw;
  bidHash = bidHash.toLowerCase();
  if (!/^0x[a-f0-9]{64}$/.test(bidHash)) {
    throw new Error(`Invalid bidHash format. Expected 0x + 64 hex chars, got: ${bidHashRaw}`);
  }

  let technicalHash = technicalHashRaw.startsWith("0x") ? technicalHashRaw : "0x" + technicalHashRaw;
  technicalHash = technicalHash.toLowerCase();
  if (!/^0x[a-f0-9]{64}$/.test(technicalHash)) {
    throw new Error(`Invalid technicalHash format. Expected 0x + 64 hex chars, got: ${technicalHashRaw}`);
  }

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

  // Check if bidder already submitted a bid for this project (optional pre-check)
  // Note: If this fails, the simulation below will catch the error anyway
  try {
    const hasBid = await contract.hasBid(projectId, wallet.address);
    if (hasBid) {
      throw new Error(`Bidder ${wallet.address} has already submitted a bid for project ${projectId}`);
    }
  } catch (e) {
    // If hasBid check fails, silently continue - simulation will catch the error
    // This can happen if the project doesn't exist or the function reverts for other reasons
  }

  // Simulate transaction first to catch revert reasons
  try {
    await contract.submitBid.staticCall(
      projectId,
      bidHash,
      technicalHash,
      amount
    );
  } catch (simError) {
    // Extract revert reason - prioritize custom error names
    let errorMsg = simError.message || String(simError);
    
    // Try to extract custom error name from the error data
    if (simError.data) {
      try {
        const decodedError = contract.interface.parseError(simError.data);
        if (decodedError) {
          // Format: TrustTender__AlreadyBid() or TrustTender__ProjectNotFound(32)
          const argsStr = decodedError.args && decodedError.args.length > 0 
            ? `(${decodedError.args.join(', ')})` 
            : '()';
          errorMsg = `${decodedError.name}${argsStr}`;
        }
      } catch (decodeErr) {
        // If decoding fails, try other methods
      }
    }
    
    // Fallback to reason if available
    if (errorMsg === simError.message && simError.reason) {
      errorMsg = simError.reason;
    } else if (errorMsg === simError.message && simError.error) {
      errorMsg = simError.error.message || String(simError.error);
    }
    
    // Provide user-friendly error message
    throw new Error(`Transaction would revert: ${errorMsg}`);
  }

  const overrides = {};
  if (gasLimit) overrides.gasLimit = gasLimit;
  if (gasPrice) overrides.gasPrice = gasPrice;

  // Submit transaction with timeout (60 seconds)
  let tx;
  try {
    const txPromise = contract.submitBid(
      projectId,
      bidHash,
      technicalHash,
      amount,
      overrides
    );
    
    const timeoutPromise = new Promise((_, reject) => 
      setTimeout(() => reject(new Error("Transaction submission timeout after 60 seconds")), 60000)
    );
    
    tx = await Promise.race([txPromise, timeoutPromise]);
  } catch (txError) {
    let errorMsg = txError.message || String(txError);
    
    // Try to extract revert reason
    if (txError.reason) {
      errorMsg = `Transaction submission failed: ${txError.reason}`;
    } else if (txError.error) {
      errorMsg = `Transaction submission failed: ${txError.error.message || txError.error}`;
    }
    
    throw new Error(errorMsg);
  }

  // Wait for receipt with timeout (120 seconds)
  let receipt;
  try {
    const receiptPromise = tx.wait();
    const receiptTimeoutPromise = new Promise((_, reject) => 
      setTimeout(() => reject(new Error("Transaction receipt timeout after 120 seconds")), 120000)
    );
    
    receipt = await Promise.race([receiptPromise, receiptTimeoutPromise]);
    
    // Check receipt status
    if (receipt.status === 0) {
      // Transaction reverted - try to get revert reason
      let revertReason = "Transaction reverted (status: 0)";
      
      try {
        // Try to decode revert reason from receipt logs
        if (receipt.logs && receipt.logs.length > 0) {
          // Check for error events in logs
          for (const log of receipt.logs) {
            try {
              const parsedLog = contract.interface.parseLog(log);
              if (parsedLog) {
                // Check if it's an error event (custom errors show up as logs)
                const logName = parsedLog.name.toLowerCase();
                if (logName.includes('error') || logName.includes('revert')) {
                  revertReason = `Revert reason: ${parsedLog.name}`;
                  break;
                }
              }
            } catch (e) {
              // Continue checking other logs
            }
          }
        }
      } catch (e) {
        // If we can't get revert reason, use generic message
      }
      
      throw new Error(revertReason);
    }
  } catch (receiptError) {
    // ethers.js throws an error when receipt.status === 0
    // Try to extract revert reason from the error
    let errorMsg = receiptError.message || String(receiptError);
    
    // Check if this is a revert error
    if (receiptError.receipt && receiptError.receipt.status === 0) {
      receipt = receiptError.receipt;
      errorMsg = "Transaction reverted (status: 0)";
      
      // Try to get revert reason from receipt logs
      try {
        if (receipt.logs && receipt.logs.length > 0) {
          for (const log of receipt.logs) {
            try {
              const parsedLog = contract.interface.parseLog(log);
              if (parsedLog) {
                const logName = parsedLog.name.toLowerCase();
                if (logName.includes('error') || logName.includes('revert')) {
                  errorMsg = `Transaction reverted: ${parsedLog.name}`;
                  break;
                }
              }
            } catch (e) {
              // Continue
            }
          }
        }
      } catch (e) {
        // Use default error message
      }
    } else if (tx && tx.hash) {
      // Transaction was sent but receipt wait failed
      errorMsg = `Transaction sent (hash: ${tx.hash}) but failed to get receipt: ${receiptError.message}`;
    }
    
    throw new Error(errorMsg);
  }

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
