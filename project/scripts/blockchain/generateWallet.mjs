import process from "node:process";
import { ethers } from "ethers";

async function main() {
  const wallet = ethers.Wallet.createRandom();
  process.stdout.write(
    JSON.stringify({
      address: wallet.address,
      privateKey: wallet.privateKey, // 0x...
    })
  );
}

main().catch((err) => {
  process.stderr.write(err?.stack || String(err));
  process.exit(1);
});


