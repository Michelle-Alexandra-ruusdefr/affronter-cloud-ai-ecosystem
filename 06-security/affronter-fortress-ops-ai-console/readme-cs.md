# Affronter Fortress Ops & AI Console v2.5.1 — Čeština (CS)

> Zero-Trust konzole, tým 25 AI agentů, obrázky/video/hudba/rádio v chatu, mikrofon-do-médií a 20 jazyků.

**Vendor:** Affronter II | AI-Development and Digital Services GmbH · Leopoldstraße 2–8, 32051 Herford, Deutschland
**Ecosystem:** Affronter Cloud AI-Ecosystem · **Version:** 2.5.1 · **PHP:** >= 7.4

## Popis

Affronter Fortress Ops & AI Console v2.5.0 přináší přímou tvorbu obrázků, videí, hudby a rádiového hlasu v AI chatu, mikrofonní přepis pomocí gemini-transcribe-1 a rozhraní ve 20 jazycích.

## Klíčové funkce (v2.3.0 – v2.5.0)

- Generování v chatu: Obrázky (Nano Banana 3), Videa (Omni 1.2), Hudba (Lyria 4) a Rádiový hlas (/bild, /video, /musik, /radio).
- Mikrofon → Text, Obrázek, Video, Rádiový hlas a Hudba přes gemini-transcribe-1.
- 25 AI agentů, SFTP/SMTP TLS pinning, 12 Mars Magiccards a 20jazyčné README menu.

## Instalace

1. Nahrajte ZIP přes WordPress → Pluginy → Instalace pluginů.
2. Sídlo: Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford, Německo.

## Seznam změn

- 2.5.1 — Fix für AI-Chat-Layout (.aff-compose + .aff-compose-row gegen zusammengepressten Prompt/vertikale Linie), Sanitizer-Schutz gegen defekte <img>-Platzhalter, Api-Revision 2026-05-20 Header + 3-stufiges Gemini Bildgenerierungs-Fallback (Nano Banana Interactions -> Minimal Interactions -> generateContent IMAGE).
- 2.5.0 — Chat-Mediengenerierung (Bilder, Videos, Musik, Radio-Voice inkl. /bild, /video, /musik, /radio), Browser-Mikrofon + gemini-transcribe-1 (Mic→Text/Bild/Video/Radio/Musik), Radio-Voice Studio Presets, 20-Sprachen-UI & Plugins-Card README-Dropdown-Pill mit 40 lokalisierten READMEs.
- 2.4.1 — SFTP libcurl+known_hosts /~/ Chroot-Fix, 4-Schritt SFTP-Debugger & volle Gemini v1beta Media Studio Suite (Nano Banana 3/2.1, TTS 3.8, Lyria 4, Omni 1.2 Video, Deep Research, Decision 2, Embedding 2).
- 2.3.1 — Pure-PHP SSH-2 Host-Key-Probe ohne exec() & All-Inkl SFTP/SMTP TLS Pinning.
