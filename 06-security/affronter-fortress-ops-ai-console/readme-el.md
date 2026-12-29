# Affronter Fortress Ops & AI Console v2.5.1 — Ελληνικά (GR)

> Κονσόλα Zero-Trust, Ομάδα 25 Πρακτόρων AI, Εικόνα/Βίντεο/Μουσική/Ραδιόφωνο στη Συνομιλία & 20 γλώσσες.

**Vendor:** Affronter II | AI-Development and Digital Services GmbH · Leopoldstraße 2–8, 32051 Herford, Deutschland
**Ecosystem:** Affronter Cloud AI-Ecosystem · **Version:** 2.5.1 · **PHP:** >= 7.4

## Περιγραφή

Το Affronter Fortress Ops & AI Console v2.5.0 προσφέρει άμεση δημιουργία εικόνας, βίντεο, μουσικής και ραδιοφωνικής φωνής μέσα στη συνομιλία AI, μεταγραφή μικροφώνου (gemini-transcribe-1) και υποστήριξη 20 γλωσσών.

## Βασικά Χαρακτηριστικά (v2.3.0 – v2.5.0)

- Δημιουργία Εικόνας, Βίντεο, Μουσικής & Radio-Voice απευθείας στο Chat (/bild, /video, /musik, /radio).
- Μικρόφωνο → Κείμενο / Εικόνα / Βίντεο / Ραδιόφωνο / Μουσική με gemini-transcribe-1.
- 25 Πράκτορες AI, SFTP/SMTP TLS Pinning, 12 Mars Magiccards & μενού README 20 γλωσσών.

## Εγκατάσταση

1. Ανεβάστε το ZIP στο WordPress → Πρόσθετα → Προσθήκη νέου.
2. Έδρα: Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford, Γερμανία.

## Αλλαγές

- 2.5.1 — Fix für AI-Chat-Layout (.aff-compose + .aff-compose-row gegen zusammengepressten Prompt/vertikale Linie), Sanitizer-Schutz gegen defekte <img>-Platzhalter, Api-Revision 2026-05-20 Header + 3-stufiges Gemini Bildgenerierungs-Fallback (Nano Banana Interactions -> Minimal Interactions -> generateContent IMAGE).
- 2.5.0 — Chat-Mediengenerierung (Bilder, Videos, Musik, Radio-Voice inkl. /bild, /video, /musik, /radio), Browser-Mikrofon + gemini-transcribe-1 (Mic→Text/Bild/Video/Radio/Musik), Radio-Voice Studio Presets, 20-Sprachen-UI & Plugins-Card README-Dropdown-Pill mit 40 lokalisierten READMEs.
- 2.4.1 — SFTP libcurl+known_hosts /~/ Chroot-Fix, 4-Schritt SFTP-Debugger & volle Gemini v1beta Media Studio Suite (Nano Banana 3/2.1, TTS 3.8, Lyria 4, Omni 1.2 Video, Deep Research, Decision 2, Embedding 2).
- 2.3.1 — Pure-PHP SSH-2 Host-Key-Probe ohne exec() & All-Inkl SFTP/SMTP TLS Pinning.
