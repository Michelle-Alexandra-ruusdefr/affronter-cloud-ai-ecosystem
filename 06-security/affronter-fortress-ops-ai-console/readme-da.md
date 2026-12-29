# Affronter Fortress Ops & AI Console v2.5.1 — Dansk (DK)

> Zero-Trust Ops Konsol, 25 AI-agenter, Billede/Video/Musik/Radio i Chat, Mikrofon-til-Medie & 20 sprog.

**Vendor:** Affronter II | AI-Development and Digital Services GmbH · Leopoldstraße 2–8, 32051 Herford, Deutschland
**Ecosystem:** Affronter Cloud AI-Ecosystem · **Version:** 2.5.1 · **PHP:** >= 7.4

## Beskrivelse

Affronter Fortress Ops & AI Console v2.5.0 samler sikker WordPress-drift, 25 AI-agenter, mediegenerering direkte i chatten og mikrofontransskription med gemini-transcribe-1 på 20 sprog.

## Funktioner (v2.3.0 – v2.5.0)

- Generér billeder, videoer, musik og Radio-Voice direkte i AI-chatten (/bild, /video, /musik, /radio).
- Mikrofon → Tekst, Billede, Video, Radio-Voice & Musik via gemini-transcribe-1.
- 25 AI-agenter, SFTP/SMTP TLS pinning, 12 Mars Magiccards & 20-sprogs README-pill.

## Installation

1. Upload ZIP i WordPress → Plugins → Tilføj nyt.
2. Hovedkontor: Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford, Tyskland.

## Ændringslog

- 2.5.1 — Fix für AI-Chat-Layout (.aff-compose + .aff-compose-row gegen zusammengepressten Prompt/vertikale Linie), Sanitizer-Schutz gegen defekte <img>-Platzhalter, Api-Revision 2026-05-20 Header + 3-stufiges Gemini Bildgenerierungs-Fallback (Nano Banana Interactions -> Minimal Interactions -> generateContent IMAGE).
- 2.5.0 — Chat-Mediengenerierung (Bilder, Videos, Musik, Radio-Voice inkl. /bild, /video, /musik, /radio), Browser-Mikrofon + gemini-transcribe-1 (Mic→Text/Bild/Video/Radio/Musik), Radio-Voice Studio Presets, 20-Sprachen-UI & Plugins-Card README-Dropdown-Pill mit 40 lokalisierten READMEs.
- 2.4.1 — SFTP libcurl+known_hosts /~/ Chroot-Fix, 4-Schritt SFTP-Debugger & volle Gemini v1beta Media Studio Suite (Nano Banana 3/2.1, TTS 3.8, Lyria 4, Omni 1.2 Video, Deep Research, Decision 2, Embedding 2).
- 2.3.1 — Pure-PHP SSH-2 Host-Key-Probe ohne exec() & All-Inkl SFTP/SMTP TLS Pinning.
