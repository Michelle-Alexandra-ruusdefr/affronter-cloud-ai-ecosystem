=== Affronter Fortress Ops & AI Console (Lietuvių (LT)) ===
Contributors: affronter
Tags: zero-trust, ai-agents, gemini, video, music, radio-voice, microphone, sftp, mars-sol
Requires at least: 6.2
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 2.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero-Trust pultas, 25 AI agentų komanda, vaizdo/garso/muzikos/radijo generavimas pokalbyje ir 20 kalbų.

== Aprašymas ==
Affronter Fortress Ops & AI Console v2.5.0 sujungia saugų WordPress valdymą, tiesioginę medijos generaciją AI pokalbyje ir mikrofono įvestį per gemini-transcribe-1 su 20 kalbų palaikymu.

Company: Affronter II | AI-Development and Digital Services GmbH · Leopoldstraße 2–8, 32051 Herford, Deutschland

== Pagrindinės funkcijos (v2.3.0 – v2.5.0) ==
* Vaizdai, video, muzika ir Radio-Voice tiesiogiai AI pokalbyje (/bild, /video, /musik, /radio).
* Mikrofonas → Tekstas, Vaizdas, Video, Radijas ir Muzika su gemini-transcribe-1.
* 25 AI agentai, SFTP/SMTP TLS apsauga, 12 Mars Magiccards ir 20 kalbų README mygtukas.

== Diegimas ==
1. Įkelkite ZIP per WordPress → Įskiepiai → Pridėti naują.
2. Būstinė: Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford, Vokietija.

== Pakeitimai ==
= 2.5.1 =
* 2.5.1 — Fix für AI-Chat-Layout (.aff-compose + .aff-compose-row gegen zusammengepressten Prompt/vertikale Linie), Sanitizer-Schutz gegen defekte <img>-Platzhalter, Api-Revision 2026-05-20 Header + 3-stufiges Gemini Bildgenerierungs-Fallback (Nano Banana Interactions -> Minimal Interactions -> generateContent IMAGE).
= 2.5.0 =
* 2.5.0 — Chat-Mediengenerierung (Bilder, Videos, Musik, Radio-Voice inkl. /bild, /video, /musik, /radio), Browser-Mikrofon + gemini-transcribe-1 (Mic→Text/Bild/Video/Radio/Musik), Radio-Voice Studio Presets, 20-Sprachen-UI & Plugins-Card README-Dropdown-Pill mit 40 lokalisierten READMEs.
= 2.4.1 =
* 2.4.1 — SFTP libcurl+known_hosts /~/ Chroot-Fix, 4-Schritt SFTP-Debugger & volle Gemini v1beta Media Studio Suite (Nano Banana 3/2.1, TTS 3.8, Lyria 4, Omni 1.2 Video, Deep Research, Decision 2, Embedding 2).
= 2.3.1 =
* 2.3.1 — Pure-PHP SSH-2 Host-Key-Probe ohne exec() & All-Inkl SFTP/SMTP TLS Pinning.
