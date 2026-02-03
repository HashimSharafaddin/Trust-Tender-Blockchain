import { ethers } from "ethers";

const rpcUrl = "https://polygon.api.onfinality.io/public";
const provider = new ethers.JsonRpcProvider(rpcUrl);

console.log(`Testing connection to: ${rpcUrl}`);

provider.getBlockNumber()
  .then(block => {
    console.log("✓ Connected successfully! Latest block:", block);
    process.exit(0);
  })
  .catch(err => {
    console.error("✗ Connection failed:", err.message);
    console.error("Full error:", err);
    process.exit(1);
  });
