<p align="center">
	<img src="https://github.com/BetterAltayBedrock/BetterAltay/blob/master/.github/logo.png" alt="BetterAltay" width="200">
	<br><br>
	<h1 align="center">BetterAltay</h1>
	<b>A feature-rich server software for Minecraft: Bedrock Edition</b>
	<br>
	This is a fork of <a href="https://github.com/pmmp/PocketMine-MP/tree/3.28.0">PocketMine-MP</a> and <a href="https://github.com/unresolved3169/Altay">Altay</a>.
	<br><br>
	<i>This fork was created due to the inactivity of Altay and currently supports Minecraft: Bedrock Edition v26.70</i>
	<br><br>

<p align="center">
	<a href="https://discord.gg/spquK3Q66W">
		<img src="https://img.shields.io/discord/930544524655202317?color=5865F2&logo=discord&logoColor=white" alt="Discord">
	</a>
	<a href="https://www.minecraft.net/en-us/article/minecraft--bedrock-edition-26-70-changelog">
		<img src="https://img.shields.io/badge/Minecraft_1.26.70-blue?style=flat-square" alt="Minecraft">
	</a>
	<a href="https://github.com/Mojang/bedrock-protocol-docs">
		<img src="https://img.shields.io/badge/protocol-2250-yellow?style=flat-square" alt="Protocol">
	</a>
	<a href="https://github.com/BetterAltayBedrock/BetterAltay/releases">
		<img src="https://img.shields.io/github/v/release/Benedikt05/BetterAltay?color=green&label=Latest%20Release&logo=github" alt="Latest Release">
	</a>
	<a href="https://github.com/BetterAltayBedrock/BetterAltay/issues">
		<img src="https://img.shields.io/github/issues/Benedikt05/BetterAltay?color=orange" alt="Issues">
	</a>
</p>

---

## 📖 About BetterAltay

BetterAltay is a highly optimized and feature-rich server software designed for Minecraft: Bedrock Edition. It brings improvements and new functionalities to the original [Altay](https://github.com/unresolved3169/Altay) project, offering a better experience for server owners who want more features and stability.

### ✨ Features

- **Extended Compatibility**: Supports the latest Minecraft Bedrock Edition.
- **Highly Optimized**: Performance improvements over the original Altay.
- **Feature-Rich**: Includes new features and bug fixes not present in the original Altay.
- **Plugin Availability**: High availability of plugins (API3) developed by the community.

---

## 🚀 Getting Started

To get started with BetterAltay, follow these steps:

1. **Download the latest `BetterAltay.phar` file** from the [Releases](https://github.com/BetterAltayBedrock/BetterAltay/releases) page.
2. **Download the `start.sh`, `start.cmd`, or `start.ps1`** from this repository and place it in the same directory as the `BetterAltay.phar` file.
3. **Obtain the PHP 8.6 binary** for your platform from [BetterAltayBedrock/PHPBuild](https://github.com/BetterAltayBedrock/PHPBuild/releases) and extract it in your server directory. Other PHP binaries do not work, because they lack the extensions that BetterAltay needs.
4. **Run the server** using `start.sh` (Linux/macOS) or `start.cmd` (Windows).

---

## 🌐 Network Settings

These settings of `server.properties` control how players find and join the server:

| Setting | Default | What it does |
|---|---|---|
| `nethernet-enabled` | `on` | Accepts players over NetherNet, the transport of the game |
| `nethernet-lan` | `on` | Shows the server in the LAN tab of the local network (UDP 7551) |
| `nethernet-xbox` | `off` | Publishes the server on Xbox Live. The first start shows a code to sign in with. Use an account that you do not play with |
| `nethernet-xbox-audience` | `friends` | Who finds it there: `friends`, `friends-of-friends` or `invite-only` |
| `nethernet-signaling-port` | `0` | TCP port that players enter. `0` uses `server-port` |
| `nethernet-session-port` | `0` | UDP port of the game traffic. `0` uses `server-port` |
| `nethernet-network-id` | `0` | Number of the server on the local network. `0` takes a random one |
| `nethernet-advertised-addresses` | | Up to 4 public IP addresses that players also try, separated by commas |
| `nethernet-join-rate-per-address` | `5` | Joins per second that one IP address may try. `0` is no limit |
| `nethernet-join-rate-total` | `30` | Joins per second that all players together may try. `0` is no limit |

`nethernet-xbox.token` keeps the Xbox account signed in. Do not share it: whoever has it has the account.

## 💬 Join Our Community

For support, discussions, and the latest updates, join our community on Discord:

[![Discord](https://img.shields.io/discord/930544524655202317?color=5865F2&logo=discord&logoColor=white)](https://discord.gg/spquK3Q66W)

---

## 📄 License

BetterAltay is licensed under the [LGPL-3.0 License](https://github.com/BetterAltayBedrock/BetterAltay/blob/master/LICENSE).

---
