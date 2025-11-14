# SkyWars Practice Server - PocketMine-MP

## Project Overview
A complete PocketMine-MP (Minecraft Bedrock Edition) server core for SkyWars practice duels, featuring advanced matchmaking, arena management, customizable kits, and Hive-inspired gameplay mechanics.

## Current State
- **Server Status**: ✅ Running on PocketMine-MP 5.37.1
- **Plugin Status**: ✅ SkyWarsPractice v1.0.0 loaded and enabled
- **Server Port**: 19132 (UDP)
- **Game Version**: Minecraft Bedrock v1.21.120

## Recent Changes (November 14, 2025)
- ✅ Installed PocketMine-MP with proper PHP binaries and extensions
- ✅ Created complete SkyWarsPractice plugin with all requested features
- ✅ Set up DevTools for development
- ✅ Extracted and configured Spellbrook map as arena
- ✅ Configured server workflow for automatic startup
- ✅ Fixed critical DuelSystem closure bug (removed undefined variable)
- ✅ Fixed countdown task cancellation (proper TaskHandler usage)
- ✅ Added queue infrastructure methods for future expansion
- ✅ Updated ScoreboardSystem to use dynamic data from config
- ✅ Added config.yml for server customization settings

## Project Architecture

### Plugin Structure
```
plugins/SkyWarsPractice/
├── plugin.yml                  # Plugin metadata and configuration
├── resources/                  # Optional resources folder
└── src/SkyWarsPractice/       # PHP source code
    ├── Main.php               # Main plugin class
    ├── Commands/              # All command implementations
    │   ├── WorldCommand.php   # World teleportation with form UI
    │   ├── ArenaCommand.php   # Arena spawn point setup
    │   ├── KitCommand.php     # Kit creation and management
    │   ├── KBEditorCommand.php # Knockback customization
    │   └── ForfeitCommand.php # Match forfeit
    ├── Events/
    │   └── PlayerEventListener.php  # All event handling
    ├── Systems/               # Core game systems
    │   ├── DuelSystem.php     # Duel request/accept system
    │   ├── ArenaSystem.php    # Arena management
    │   ├── KitSystem.php      # Kit editing and assignment
    │   ├── MatchSystem.php    # Match creation, countdown, end
    │   ├── ScoreboardSystem.php # Lobby/match scoreboards
    │   ├── CPSCounter.php     # Clicks-per-second tracking
    │   └── KnockbackSystem.php # Customizable knockback
    └── Utils/
        └── FormAPI.php        # Form UI utilities
```

### Data Storage
- **arenas.yml**: Arena spawn points and configurations
- **kits.yml**: Saved kits for each gamemode
- **players.yml**: Player stats (wins/losses)
- **knockback.yml**: Knockback settings (horizontal, vertical, cooldown)

## Features Implemented

### 1. Duel System
- **Sword Item** in lobby opens duel menu
- **Send Duel Request**: Form UI to select online players
- **View Duel Requests**: Accept incoming duel requests via form
- Automatic match creation when duel is accepted

### 2. Arena Management
- **/world**: Form UI to select and teleport to any world in worlds folder
- **/arena set**: Enable arena setting mode for current world
- **/arena player1**: Save Player 1 spawn point (location and rotation)
- **/arena player2**: Save Player 2 spawn point (location and rotation)
- Arena data saved to arenas.yml

### 3. Kit Management
- **/kit [gamemode]**: Start kit editing for specified gamemode (e.g., skywars)
- Automatically switches admin to Creative mode
- Admin equips items and armor for the kit
- Type **"save"** in chat to save kit and restore previous gamemode
- Kits automatically given to players when match starts

### 4. Match System
- **5-second countdown** in chat before match starts
- Players teleport to arena spawn points
- Kits applied automatically
- Health reset to maximum
- **On death**: Winner and loser determined, stats updated
- **On end**: Both players teleport back to lobby
- **Lobby items** given automatically (sword + compass)

### 5. Knockback Editor
- **/kbeditor**: Opens form UI with three settings:
  - Horizontal Knockback (default: 0.4)
  - Vertical Knockback (default: 0.4)
  - Hit Cooldown in ticks (default: 10)
- Settings saved to knockback.yml and applied immediately

### 6. Lobby Protection
- **PvP disabled** in lobby world
- **Block breaking disabled** in lobby (except for admins)
- **Block placing disabled** in lobby (except for admins)

### 7. Lobby Items
- **Iron Sword** (Slot 0): Opens duel menu on right-click
- **Compass** (Slot 4): Opens kit manager on right-click
- Given automatically on join and after match ends

### 8. Scoreboard System
- **Lobby Scoreboard**:
  - Server name: "Test"
  - Player ping
  - Total wins
  - Total losses
  - Players in queue (default 0)
- **Match Scoreboard**:
  - Player 1 name and ping
  - Player 2 name and ping
  - Grey MineMenu-style design

### 9. CPS Counter
- Displays above hotbar (actionbar)
- Updates in real-time as player clicks
- Shows: "CPS: [number]"
- Tracks clicks in 1-second window
- Works in both lobby and matches

### 10. Hive SkyWars Ore Mechanics
- **Iron Ore**: Drops 32 Andesite instead of iron
- **Redstone Ore**: 
  - Grants +1 heart (2 HP) per break
  - Maximum 5 extra hearts
  - Plays XP level-up sound on break
  - Counter shows: "+1 Heart (X/5)"
- **Other Ores**: Disabled (coal, gold, diamond, emerald, lapis)
- Players see message: "This ore type is disabled in SkyWars!"

### 11. Forfeit Command
- **/ff** or **/forfeit**: Exit current match
- Opponent wins automatically
- Player teleports back to lobby
- Stats updated (win for opponent, loss for forfeiter)

## Worlds

### Lobby
- Default spawn world
- Generated automatically by PocketMine
- Protected from PvP and building

### Spellbrook (Arena)
- Located in: `worlds/spellbrook/`
- Extracted from provided .mcworld file
- Ready for arena spawn point configuration
- Use `/world` to teleport and `/arena` commands to set spawn points

## How to Use

### Server Management
```bash
# Start server
./start.sh

# Or use the workflow
# Server auto-starts via "PocketMine Server" workflow
```

### First-Time Setup
1. **Set up arena spawn points**:
   ```
   /world
   (Select "spellbrook" from form)
   /arena set
   (Move to Player 1 spawn location)
   /arena player1
   (Move to Player 2 spawn location)
   /arena player2
   ```

2. **Create SkyWars kit**:
   ```
   /kit skywars
   (Equip items and armor in Creative mode)
   Type "save" in chat
   ```

3. **Configure knockback** (optional):
   ```
   /kbeditor
   (Adjust horizontal, vertical, hit cooldown in form)
   ```

### Player Gameplay
1. **Join server** → Receive lobby items (sword + compass)
2. **Right-click sword** → Open duel menu
3. **Select "Send Duel"** → Choose player to challenge
4. **Opponent accepts** → 5-second countdown starts
5. **Fight in arena** → Winner determined on death
6. **Auto-teleport to lobby** → Stats updated

### Commands Reference
- **/world** - Teleport to worlds (Admin)
- **/arena set|player1|player2** - Configure arenas (Admin)
- **/kit [gamemode]** - Edit kits (Admin)
- **/kbeditor** - Customize knockback (Admin)
- **/ff** or **/forfeit** - Exit current match (Player)

## User Preferences
- Server is configured for PvP gameplay
- Online mode enabled (Xbox Live authentication)
- Server motd: "SkyWars Practice Server"
- Max players: 20
- Default difficulty: Peaceful (1)

## Dependencies
- PocketMine-MP 5.37.1
- PHP 8.2 with PocketMine extensions
- DevTools 1.17.1+dev (for development)

## Configuration Files
- `server.properties` - Server settings (port, motd, max players)
- `pocketmine.yml` - PocketMine configuration
- `plugins/SkyWarsPractice/plugin_data/` - Plugin data files

## Development Notes
- Plugin uses folder-based loading (requires DevTools)
- To build .phar for production: `/makeplugin SkyWarsPractice`
- LSP diagnostics present but don't affect functionality
- Server automatically loads plugin on startup

## Next Steps (Future Enhancements)
- Add ELO ranking system
- Implement party system for team duels
- Add statistics dashboard
- Support multiple arena maps with rotation
- Implement replay system
