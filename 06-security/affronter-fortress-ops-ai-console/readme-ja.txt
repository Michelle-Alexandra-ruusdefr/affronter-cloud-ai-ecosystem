=== Affronter Fortress Ops & AI Console (日本語 (JP)) ===
Contributors: affronter
Tags: zero-trust, ai-agents, gemini, video, music, radio-voice, microphone, sftp, mars-sol
Requires at least: 6.2
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 2.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

ゼロトラスト運用コンソール、25体のAIエージェント、チャット内画像/動画/音楽/ラジオ音声生成、マイク音声変換、20言語対応。

== 概要 ==
Affronter Fortress Ops & AI Console v2.5.0 は、WordPress の高度なゼロトラスト管理に加え、AIチャット内での画像・動画・音楽・ラジオ音声生成、および Gemini Transcribe 1 によるマイク入力連携を20言語で提供します。

Company: Affronter II | AI-Development and Digital Services GmbH · Leopoldstraße 2–8, 32051 Herford, Deutschland

== 主な機能 (v2.3.0 – v2.5.0) ==
* チャット内メディア生成：画像（Nano Banana 3）、動画（Omni 1.2）、音楽（Lyria 4）、ラジオ音声（/bild, /video, /musik, /radio）。
* マイク録音＋gemini-transcribe-1：音声からテキスト・画像・動画・ラジオ番組・音楽へワンクリック変換。
* Radio-Voice スタジオ、25体の AI エージェント、SFTP/SMTP TLS ピニング、20言語 README ドロップダウン。

== インストール ==
1. WordPress 管理画面「プラグイン → 新規追加」から ZIP をアップロードします。
2. 本社所在地: Affronter II | AI-Development and Digital Services GmbH, Leopoldstraße 2–8, 32051 Herford, ドイツ

== 変更履歴 ==
= 2.5.1 =
* 2.5.1 — Fix für AI-Chat-Layout (.aff-compose + .aff-compose-row gegen zusammengepressten Prompt/vertikale Linie), Sanitizer-Schutz gegen defekte <img>-Platzhalter, Api-Revision 2026-05-20 Header + 3-stufiges Gemini Bildgenerierungs-Fallback (Nano Banana Interactions -> Minimal Interactions -> generateContent IMAGE).
= 2.5.0 =
* 2.5.0 — Chat-Mediengenerierung (Bilder, Videos, Musik, Radio-Voice inkl. /bild, /video, /musik, /radio), Browser-Mikrofon + gemini-transcribe-1 (Mic→Text/Bild/Video/Radio/Musik), Radio-Voice Studio Presets, 20-Sprachen-UI & Plugins-Card README-Dropdown-Pill mit 40 lokalisierten READMEs.
= 2.4.1 =
* 2.4.1 — SFTP libcurl+known_hosts /~/ Chroot-Fix, 4-Schritt SFTP-Debugger & volle Gemini v1beta Media Studio Suite (Nano Banana 3/2.1, TTS 3.8, Lyria 4, Omni 1.2 Video, Deep Research, Decision 2, Embedding 2).
= 2.3.1 =
* 2.3.1 — Pure-PHP SSH-2 Host-Key-Probe ohne exec() & All-Inkl SFTP/SMTP TLS Pinning.
