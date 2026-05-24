"""
FluxPanel Discord Python Bot — teljesen szerkeszthető
Módosítsd szabadon: parancsok, események, cog-ok
"""
import os
import discord
from discord.ext import commands
from dotenv import load_dotenv

load_dotenv()

TOKEN = os.getenv("DISCORD_TOKEN", "")
PREFIX = os.getenv("BOT_PREFIX", "!")
OWNER_ID = os.getenv("OWNER_ID", "")

intents = discord.Intents.default()
intents.message_content = True
intents.members = True

bot = commands.Bot(command_prefix=PREFIX, intents=intents, help_command=None)


@bot.event
async def on_ready():
    print(f"[FluxPanel] Bot bejelentkezve: {bot.user} (ID: {bot.user.id})")
    await bot.change_presence(activity=discord.Game(name="FluxPanel Hosting"))


@bot.command(name="ping")
async def ping(ctx):
    """Latency ellenőrzés"""
    lat = round(bot.latency * 1000)
    await ctx.send(f"🏓 Pong! `{lat}ms`")


@bot.command(name="info")
async def info(ctx):
    """Szerver információ"""
    guild = ctx.guild
    if not guild:
        await ctx.send("DM-ben nem használható.")
        return
    embed = discord.Embed(title=guild.name, color=0xE63946)
    embed.add_field(name="Tagok", value=guild.member_count)
    embed.add_field(name="Csatornák", value=len(guild.channels))
    await ctx.send(embed=embed)


@bot.command(name="reload")
@commands.is_owner()
async def reload(ctx):
    """Cog újratöltés (ha hozzáadsz cog mappát)"""
    await ctx.send("Reload — implementáld a cog rendszert igény szerint.")


@bot.event
async def on_command_error(ctx, error):
    if isinstance(error, commands.CommandNotFound):
        return
    await ctx.send(f"❌ Hiba: {error}")


if __name__ == "__main__":
    if not TOKEN:
        print("[HIBA] DISCORD_TOKEN nincs beállítva a .env fájlban!")
        exit(1)
    bot.run(TOKEN)
