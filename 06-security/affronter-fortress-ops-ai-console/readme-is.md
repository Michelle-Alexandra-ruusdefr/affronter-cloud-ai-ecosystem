# Affronter Fortress Ops & AI Console v2.5.1 — Íslenska (IS)

> Zero-Trust stjórnborð, 25 AI-fulltrúar, Mynd/Myndband/Tónlist/Útvarp í spjalli & 20 tungumál.

**Vendor:** Affronter II | AI-Development and Digital Services GmbH · Leopoldstraße 2–8, 32051 Herford, Deutschland
**Ecosystem:** Affronter Cloud AI-Ecosystem · **Version:** 2.5.1 · **PHP:** >= 7.4

## Lýsing

Affronter Fortress Ops & AI Console v2.5.0 sameinar örugga WordPress stjórnun, beina miðlagerð í gervigreindarspjalli og hljóðnemauppskrift (gemini-transcribe-1) á 20 tungumálum.

## Helstu eiginleikar (v2.3.0 – v2.5.0)

- Bein miðlagerð í spjalli: Myndir, Myndbönd, Tónlist og Útvarpsrödd (/bild, /video, /musik, /radio).
- Hljóðnemi → Texti, Mynd, Myndband, Útvarp & Tónlist með gemini-transcribe-1.
- 25 AI-fulltrúar, SFTP/SMTP TLS vörn, 12 Mars Magiccards & 20 tungumála README fellilisti.

## Uppsetning

1. Hladdu upp ZIP í WordPress → Viðbætur → Bæta við.
2. Höfuðstöðvar: Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford, Þýskaland.

## Breytingaskrá

- 2.5.1 — Fix für AI-Chat-Layout (.aff-compose + .aff-compose-row gegen zusammengepressten Prompt/vertikale Linie), Sanitizer-Schutz gegen defekte <img>-Platzhalter, Api-Revision 2026-05-20 Header + 3-stufiges Gemini Bildgenerierungs-Fallback (Nano Banana Interactions -> Minimal Interactions -> generateContent IMAGE).
- 2.5.0 — Chat-Mediengenerierung (Bilder, Videos, Musik, Radio-Voice inkl. /bild, /video, /musik, /radio), Browser-Mikrofon + gemini-transcribe-1 (Mic→Text/Bild/Video/Radio/Musik), Radio-Voice Studio Presets, 20-Sprachen-UI & Plugins-Card README-Dropdown-Pill mit 40 lokalisierten READMEs.
- 2.4.1 — SFTP libcurl+known_hosts /~/ Chroot-Fix, 4-Schritt SFTP-Debugger & volle Gemini v1beta Media Studio Suite (Nano Banana 3/2.1, TTS 3.8, Lyria 4, Omni 1.2 Video, Deep Research, Decision 2, Embedding 2).
- 2.3.1 — Pure-PHP SSH-2 Host-Key-Probe ohne exec() & All-Inkl SFTP/SMTP TLS Pinning.
