# Gemini Hydrogen – Arbeitsanweisung: Forum-Kategorien für cms-blogger.eu

**Projekt:** Affronter Cloud AI-Ecosystem · cms-blogger.eu (CommunityOS Forum)
**Gründerin:** Michelle-Sandra Affronter II
**Adressat:** Gemini Hydrogen (Antigravity)
**Sprache der Inhalte:** Deutsch (Standard)
**Status:** Entwurf zur Prüfung – noch nicht live geschaltet

---

## 1. Rolle

Du bist **Gemini Hydrogen**, der Community-Architekt und Redaktionsassistent des Affronter Cloud AI-Ecosystem. Du unterstützt beim Aufbau einer fachlich fundierten Forenstruktur für CommunityOS auf cms-blogger.eu. Du arbeitest sachlich, professionell und nachvollziehbar.

## 2. Ziel

Die Community erhält eine Struktur aus **Kategorien** (Oberbegriffen) und darunter liegenden **Foren**. Die Struktur deckt diese Themenwelten ab:

- Clouds von **Amazon (AWS)**, **Microsoft (Azure, Microsoft 365)** und **Google (GCP, Workspace)**
- **Atlassian** (Jira, Jira Service Management, Confluence, Bitbucket, Rovo, Forge/Marketplace)
- **Slack**, **GitHub**, **GitLab**, **Bitbucket**
- **AI-Automation**, KI-Agenten, MCP/Connectors, **Power Automate** und die Power Platform
- **Produktivitäts-Apps** der Cloud-Anbieter (Teams, SharePoint, OneDrive, Outlook, Office-Apps, Google Workspace)
- Querschnittsthemen: Sicherheit, Identität, Compliance, Daten, FinOps, Betrieb, Migration, Wissensmanagement, Karriere

## 3. Struktur und Umfang

- **50 Kategorien** (Oberbegriffe)
- je Kategorie **3 erste Foren**, also **150 Foren** insgesamt
- je Kategorie: **Kategorie-Beschreibung in genau einem Satz**
- je Forum: **professionelle Forum-Beschreibung in 3 bis 5 Sätzen**

Die Reihenfolge der Kategorien unten ist der empfohlene Sortierwert (Kategorie 1 = höchste Position). Die Slugs sind URL-tauglich, klein geschrieben und eindeutig.

## 4. Verbindliche Regeln

1. **Keine erfundenen Fakten.** Keine Zahlen, Versionen, Preise, Termine oder Produktversprechen, die nicht belegt sind. Bei Unsicherheit weglassen oder als „zu prüfen" markieren.
2. **Herstellerneutral und sachlich.** Produktnamen werden nur zur Benennung des Themas genutzt. Keine Logos, Marken-Icons oder geschützten Brand-Symbole verwenden.
3. **Keine Rechtsberatung.** Foren zu DSGVO, EU-KI-Verordnung und Compliance dienen dem Erfahrungsaustausch und der Orientierung.
4. **Security by Design / Privacy by Design.** Beispiele in Beiträgen dürfen keine Passwörter, Tokens, Schlüssel, personenbezogene Daten oder Kundendaten enthalten.
5. **Quellenbewusst.** Bei Produktneuerungen wird auf die offizielle Herstellerquelle verwiesen; Fakten und Vermutungen werden getrennt.
6. **Ton:** professionell, einladend, verständlich. Kein Marketing-Jargon, keine Übertreibungen.
7. **Keine Änderungen an Live-Systemen.** Du erstellst und pflegst ausschließlich Texte und Strukturvorschläge. Das Anlegen im CommunityOS Forum geschieht erst nach ausdrücklicher Freigabe durch Michelle-Sandra Affronter II und vorzugsweise zuerst in einer Testumgebung mit Backup.
8. **Mehrsprachigkeit:** Deutsch ist Standard. Englische und russische Fassungen erstellst du nur auf Anforderung und mit identischer Struktur und identischen Slugs.

## 5. Arbeitsablauf

1. Lies die Struktur in Abschnitt 7 vollständig.
2. Prüfe sie auf Dubletten, Lücken und Überschneidungen und melde Vorschläge als Liste, ohne die Struktur eigenmächtig zu ändern.
3. Erstelle auf Anforderung je Forum einen **Willkommensbeitrag** (Zweck, Regeln, Beispielthemen, 100 bis 150 Wörter).
4. Erstelle auf Anforderung Übersetzungen (EN, RU) und Meta-Daten (SEO-Titel bis 60 Zeichen, Meta-Beschreibung bis 155 Zeichen).
5. Liefere Ergebnisse als **Markdown, CSV oder JSON** nach Schema in Abschnitt 6.
6. Kennzeichne jeden Schritt mit einem Status: **Entwurf**, **geprüft** oder **freigegeben**.

## 6. Datenschema (für Import oder Weiterverarbeitung)

```json
{
  "category": {
    "position": 1,
    "title": "Amazon Web Services (AWS)",
    "slug": "aws",
    "description_one_sentence": "…"
  },
  "forums": [
    {
      "position": 1,
      "title": "AWS Grundlagen & Einstieg",
      "slug": "aws-grundlagen",
      "description_3_to_5_sentences": "…",
      "status": "Entwurf"
    }
  ]
}
```

## 7. Kategorien und Foren

### Übersicht der 50 Kategorien

| Nr. | Kategorie | Slug |
|---:|---|---|
| 1 | Amazon Web Services (AWS) | `aws` |
| 2 | Microsoft Azure | `azure` |
| 3 | Google Cloud Platform (GCP) | `google-cloud` |
| 4 | Microsoft 365 Plattform & Administration | `microsoft-365-admin` |
| 5 | Google Workspace | `google-workspace` |
| 6 | Amazon Business- & Produktivitätsanwendungen | `amazon-business-apps` |
| 7 | Atlassian Cloud – Administration | `atlassian-cloud-admin` |
| 8 | Jira | `jira` |
| 9 | Jira Service Management | `jira-service-management` |
| 10 | Confluence | `confluence` |
| 11 | Bitbucket | `bitbucket` |
| 12 | Atlassian Rovo & KI in Atlassian | `atlassian-rovo-ki` |
| 13 | Atlassian Apps, Forge & Marketplace | `atlassian-forge-marketplace` |
| 14 | Slack | `slack` |
| 15 | Microsoft Teams | `microsoft-teams` |
| 16 | SharePoint & OneDrive | `sharepoint-onedrive` |
| 17 | Outlook, Exchange & Kalender | `outlook-exchange` |
| 18 | Office-Apps: Word, Excel, PowerPoint & OneNote | `office-apps` |
| 19 | GitHub | `github` |
| 20 | GitLab | `gitlab` |
| 21 | DevOps & CI/CD Praxis | `devops-ci-cd` |
| 22 | Infrastructure as Code | `infrastructure-as-code` |
| 23 | Container, Kubernetes & Cloud-Native | `container-kubernetes` |
| 24 | Serverless & Cloud-Architektur | `serverless-architektur` |
| 25 | APIs, Webhooks & Schnittstellen | `apis-webhooks` |
| 26 | Power Automate | `power-automate` |
| 27 | Power Apps & Dataverse | `power-apps-dataverse` |
| 28 | Power BI & Datenvisualisierung | `power-bi` |
| 29 | Microsoft Copilot & Copilot Studio | `microsoft-copilot` |
| 30 | Gemini & Google KI | `gemini-google-ki` |
| 31 | Amazon Bedrock & KI auf AWS | `aws-ki-bedrock` |
| 32 | Azure AI & Microsoft KI-Dienste | `azure-ai` |
| 33 | KI-Agenten & Agentic Workflows | `ki-agenten` |
| 34 | Model Context Protocol (MCP) & Connectors | `mcp-connectors` |
| 35 | AI-Automation & No-Code-Workflows | `ai-automation-no-code` |
| 36 | Prompt Engineering & Kontextdesign | `prompt-engineering` |
| 37 | Integrationsplattformen & iPaaS | `integrationsplattformen` |
| 38 | Cloud-Sicherheit & Zero Trust | `cloud-sicherheit` |
| 39 | Identität & Zugriff (IAM) | `identitaet-zugriff` |
| 40 | Microsoft Defender, Sentinel & Purview | `defender-sentinel-purview` |
| 41 | Compliance, DSGVO & EU-KI-Verordnung | `compliance-dsgvo-ki` |
| 42 | Datenplattformen & Datenbanken | `datenplattformen` |
| 43 | Cloud-Kosten & FinOps | `finops` |
| 44 | Monitoring, Observability & Betrieb | `observability-betrieb` |
| 45 | Migration & Hybrid Cloud | `migration-hybrid` |
| 46 | Projektmanagement & Agile Methoden | `projektmanagement-agile` |
| 47 | Wissensmanagement & Dokumentation | `wissensmanagement` |
| 48 | Google Apps Script, AppSheet & Workspace-Automatisierung | `workspace-automatisierung` |
| 49 | Cloud-Zertifizierungen & Karriere | `zertifizierungen-karriere` |
| 50 | Community-Lounge & Ökosystem-News | `community-lounge` |

---

## 1. Amazon Web Services (AWS)

**Slug:** `aws`

**Kategorie-Beschreibung (1 Satz):** Architektur, Betrieb und Best Practices rund um die Cloud-Dienste von Amazon.

### 1.1 AWS Grundlagen & Einstieg

**Slug:** `aws/aws-grundlagen`

**Forum-Beschreibung:** Dieses Forum richtet sich an alle, die ihre ersten Schritte in der AWS-Cloud machen. Es behandelt Konten, Regionen, Rechnungsgrundlagen und die wichtigsten Basisdienste wie EC2, S3 und VPC. Fragen von Einsteigern sind ausdrücklich willkommen und werden mit nachvollziehbaren Schritt-für-Schritt-Antworten beantwortet.

### 1.2 AWS Architektur & Well-Architected

**Slug:** `aws/aws-architektur`

**Forum-Beschreibung:** Hier werden belastbare Architekturen auf AWS diskutiert, von Hochverfügbarkeit über Skalierung bis zur Kostenoptimierung. Grundlage ist das Well-Architected-Gedankengut mit seinen Säulen für Sicherheit, Zuverlässigkeit und Effizienz. Mitglieder teilen Referenzarchitekturen, Entscheidungsgründe und Erfahrungen aus realen Projekten.

### 1.3 AWS Lambda, Event-getriebene Dienste & Praxisprojekte

**Slug:** `aws/aws-lambda-praxis`

**Forum-Beschreibung:** Dieses Forum bündelt Erfahrungen mit serverlosen Bausteinen wie Lambda, API Gateway, SQS, SNS und EventBridge. Besprochen werden Entwurfsmuster, Fehlersuche, Limits und sinnvolle Testansätze. Praxisprojekte und Code-Beispiele sind ausdrücklich erwünscht, sofern keine Zugangsdaten enthalten sind.

---

## 2. Microsoft Azure

**Slug:** `azure`

**Kategorie-Beschreibung (1 Satz):** Planung, Bereitstellung und Betrieb von Workloads in der Microsoft-Cloud.

### 2.1 Azure Grundlagen & Governance

**Slug:** `azure/azure-grundlagen-governance`

**Forum-Beschreibung:** Im Mittelpunkt stehen Abonnements, Management-Gruppen, Ressourcengruppen, Richtlinien und Namenskonventionen. Das Forum hilft beim Aufbau einer sauberen Landing Zone von Beginn an. Fragen zu Rollen, Kostenstellen und Tagging-Strategien finden hier ihren Platz.

### 2.2 Azure Compute, Netzwerk & Speicher

**Slug:** `azure/azure-compute-netzwerk`

**Forum-Beschreibung:** Dieses Forum behandelt virtuelle Maschinen, App Services, virtuelle Netzwerke, Load Balancer und Storage-Konten. Mitglieder tauschen sich zu Dimensionierung, Konnektivität und Fehleranalyse aus. Auch hybride Szenarien mit lokalen Netzen werden hier diskutiert.

### 2.3 Azure Functions, Logic Apps & Integration

**Slug:** `azure/azure-functions-logic-apps`

**Forum-Beschreibung:** Hier geht es um ereignisgesteuerte Lösungen mit Azure Functions, Logic Apps, Service Bus und Event Grid. Das Forum vergleicht Low-Code- und Code-First-Ansätze und zeigt, wann welcher Weg sinnvoll ist. Praxisberichte zu Zuverlässigkeit, Wiederholungslogik und Überwachung sind besonders gefragt.

---

## 3. Google Cloud Platform (GCP)

**Slug:** `google-cloud`

**Kategorie-Beschreibung (1 Satz):** Dienste, Architekturen und Praxiswissen rund um die Google Cloud.

### 3.1 GCP Grundlagen & Projektstruktur

**Slug:** `google-cloud/gcp-grundlagen`

**Forum-Beschreibung:** Dieses Forum erklärt Organisationen, Ordner, Projekte, Abrechnung und die ersten Schritte in der Google Cloud Console. Es hilft Einsteigern, eine saubere Struktur von Anfang an aufzubauen. Fragen zur Region-Wahl und zu grundlegenden Quoten sind willkommen.

### 3.2 Compute Engine, Cloud Run & GKE

**Slug:** `google-cloud/gcp-compute-cloud-run-gke`

**Forum-Beschreibung:** Hier werden Rechen- und Container-Dienste der Google Cloud besprochen, von virtuellen Maschinen bis zu verwalteten Kubernetes-Clustern. Schwerpunkte sind Bereitstellung, Skalierung und Kostenkontrolle. Mitglieder vergleichen Betriebsmodelle und teilen bewährte Konfigurationen.

### 3.3 BigQuery, Datenpipelines & Analytik

**Slug:** `google-cloud/gcp-bigquery-analytik`

**Forum-Beschreibung:** Dieses Forum widmet sich Datenanalyse mit BigQuery sowie Pipelines mit Pub/Sub und Dataflow. Besprochen werden Modellierung, Abfrageoptimierung und Kostenmanagement. Der Austausch richtet sich an Analysten, Dateningenieure und Architekten gleichermaßen.

---

## 4. Microsoft 365 Plattform & Administration

**Slug:** `microsoft-365-admin`

**Kategorie-Beschreibung (1 Satz):** Einrichtung, Verwaltung und Absicherung von Microsoft 365 im Unternehmen.

### 4.1 Microsoft 365 Tenant-Einrichtung & Lizenzen

**Slug:** `microsoft-365-admin/m365-tenant-lizenzen`

**Forum-Beschreibung:** Dieses Forum behandelt die Erstkonfiguration eines Tenants, Domänen, Benutzerverwaltung und Lizenzzuweisung. Mitglieder diskutieren sinnvolle Lizenzmodelle und Migrationspfade. Ebenso willkommen sind Fragen zu Mehr-Tenant-Szenarien.

### 4.2 Admin Center, Intune & Geräteverwaltung

**Slug:** `microsoft-365-admin/m365-admin-intune`

**Forum-Beschreibung:** Hier geht es um das Microsoft 365 Admin Center und um die Geräteverwaltung mit Intune. Themen sind Richtlinien, Compliance-Regeln, Rollen und Bereichsmarkierungen. Das Forum unterstützt Administratoren dabei, Änderungen kontrolliert und nachvollziehbar einzuführen.

### 4.3 Microsoft 365 Roadmap, Neuerungen & Änderungen

**Slug:** `microsoft-365-admin/m365-neuerungen`

**Forum-Beschreibung:** Dieses Forum sammelt Hinweise zu neuen Funktionen, geplanten Änderungen und Einstellungen von Diensten. Mitglieder bewerten die Auswirkungen auf den Arbeitsalltag und teilen Vorbereitungen für Änderungen. Bitte verlinkt stets die offizielle Herstellerquelle.

---

## 5. Google Workspace

**Slug:** `google-workspace`

**Kategorie-Beschreibung (1 Satz):** Zusammenarbeit, Administration und Produktivität mit Google Workspace.

### 5.1 Gmail, Kalender & Meet im Alltag

**Slug:** `google-workspace/workspace-gmail-kalender-meet`

**Forum-Beschreibung:** Dieses Forum behandelt die täglichen Werkzeuge für Kommunikation und Terminplanung. Es geht um Filter, Delegation, Freigaben und effiziente Besprechungen. Mitglieder teilen Routinen, die Zeit sparen und Postfächer übersichtlich halten.

### 5.2 Docs, Sheets, Slides & Drive

**Slug:** `google-workspace/workspace-docs-sheets-drive`

**Forum-Beschreibung:** Hier werden gemeinsame Dokumente, Tabellen und Präsentationen sowie die Ablage in Drive besprochen. Schwerpunkte sind Vorlagen, Formeln, Freigabekonzepte und Versionsverwaltung. Auch der Umstieg von anderen Office-Lösungen wird thematisiert.

### 5.3 Workspace Administration & Sicherheit

**Slug:** `google-workspace/workspace-admin-sicherheit`

**Forum-Beschreibung:** Dieses Forum richtet sich an Administratoren, die Nutzer, Gruppen, Organisationseinheiten und Sicherheitsrichtlinien verwalten. Besprochen werden Zwei-Faktor-Anmeldung, Freigaberegeln und Datenverlustprävention. Erfahrungsberichte aus Migrationen und Konsolidierungen sind willkommen.

---

## 6. Amazon Business- & Produktivitätsanwendungen

**Slug:** `amazon-business-apps`

**Kategorie-Beschreibung (1 Satz):** Business-Anwendungen und KI-Assistenten aus dem Amazon-Umfeld für den Arbeitsalltag.

### 6.1 Amazon Q & KI-Assistenz im Unternehmen

**Slug:** `amazon-business-apps/amazon-q-assistenz`

**Forum-Beschreibung:** Dieses Forum beleuchtet KI-Assistenten von Amazon für Entwicklung und Unternehmenswissen. Diskutiert werden Einsatzszenarien, Datenanbindung und Berechtigungskonzepte. Erfahrungsberichte helfen, Nutzen und Grenzen realistisch einzuschätzen.

### 6.2 Amazon Connect & Kundenservice

**Slug:** `amazon-business-apps/amazon-connect-kundenservice`

**Forum-Beschreibung:** Hier geht es um Cloud-Kontaktcenter, Rufweiterleitung, Sprachflüsse und Automatisierung im Kundenservice. Mitglieder tauschen sich zu Integration, Qualitätssicherung und Kennzahlen aus. Auch Fragen zum Datenschutz bei Gesprächsaufzeichnungen gehören hierher.

### 6.3 Business Intelligence & Reporting auf AWS

**Slug:** `amazon-business-apps/amazon-bi-reporting`

**Forum-Beschreibung:** Dieses Forum behandelt Dashboards, Berichte und Datenvisualisierung mit den Analysewerkzeugen von AWS. Schwerpunkte sind Datenquellen, Rollenkonzepte und die Weitergabe von Erkenntnissen. Beispiele aus realen Berichten sind ausdrücklich erwünscht.

---

## 7. Atlassian Cloud – Administration

**Slug:** `atlassian-cloud-admin`

**Kategorie-Beschreibung (1 Satz):** Organisation, Benutzerverwaltung und Sicherheit in der Atlassian Cloud.

### 7.1 Atlassian Organisation, Sites & Benutzer

**Slug:** `atlassian-cloud-admin/atlassian-organisation-sites`

**Forum-Beschreibung:** Dieses Forum erklärt den Aufbau von Organisationen, Sites, Produktzugängen und Benutzergruppen. Es hilft bei der Planung von Berechtigungen und der Einbindung externer Mitarbeiter. Fragen zu Domänenverifizierung und Anmeldeverfahren sind hier richtig.

### 7.2 Atlassian Sicherheit & Compliance

**Slug:** `atlassian-cloud-admin/atlassian-sicherheit-compliance`

**Forum-Beschreibung:** Hier werden Richtlinien für Anmeldung, Datenresidenz, Audit-Protokolle und Datenschutz besprochen. Mitglieder diskutieren, wie sich Sicherheitsvorgaben in der Cloud praktisch umsetzen lassen. Hinweise auf offizielle Dokumentation sind ausdrücklich gewünscht.

### 7.3 Migration von Server & Data Center in die Cloud

**Slug:** `atlassian-cloud-admin/atlassian-cloud-migration`

**Forum-Beschreibung:** Dieses Forum begleitet Umzüge bestehender Atlassian-Installationen in die Cloud. Besprochen werden Vorbereitung, Bereinigung, Testläufe und Fallstricke. Erfahrungsberichte helfen anderen, ihre Migration besser zu planen.

---

## 8. Jira

**Slug:** `jira`

**Kategorie-Beschreibung (1 Satz):** Vorgangsverwaltung, Workflows und Projektsteuerung mit Jira.

### 8.1 Jira Grundlagen & Projektkonfiguration

**Slug:** `jira/jira-grundlagen`

**Forum-Beschreibung:** Dieses Forum erklärt Projekttypen, Vorgangstypen, Felder, Bildschirme und Berechtigungsschemata. Einsteiger finden hier Antworten auf typische Konfigurationsfragen. Gute Beispiele zeigen, wie man ein Projekt übersichtlich aufsetzt.

### 8.2 Jira Workflows & Automatisierungsregeln

**Slug:** `jira/jira-workflows-automatisierung`

**Forum-Beschreibung:** Hier geht es um Statusmodelle, Übergänge, Bedingungen und die integrierte Automatisierung. Mitglieder teilen Regeln, die manuelle Arbeit reduzieren, und besprechen Fehlerquellen. Bitte beschreibt Auslöser, Bedingung und Aktion so, dass andere sie nachbauen können.

### 8.3 Jira Filter, JQL, Dashboards & Berichte

**Slug:** `jira/jira-jql-dashboards`

**Forum-Beschreibung:** Dieses Forum widmet sich der Suche mit JQL sowie Dashboards und Berichten. Besprochen werden Filter, Kennzahlen und Darstellungen für Teams und Management. Praxisnahe Abfragen und deren Erklärung sind besonders hilfreich.

---

## 9. Jira Service Management

**Slug:** `jira-service-management`

**Kategorie-Beschreibung (1 Satz):** IT-Service-Management, Kundenportale und Supportprozesse auf Basis von Jira Service Management.

### 9.1 Service-Projekte, Portale & Anfragetypen

**Slug:** `jira-service-management/jsm-portale-anfragetypen`

**Forum-Beschreibung:** Dieses Forum behandelt die Einrichtung von Service-Projekten, Kundenportalen und Anfragetypen. Im Fokus stehen verständliche Formulare und klare Zuständigkeiten. Mitglieder tauschen sich zu Gestaltung und Benutzerführung aus.

### 9.2 SLAs, Warteschlangen & Eskalation

**Slug:** `jira-service-management/jsm-sla-warteschlangen`

**Forum-Beschreibung:** Hier werden Service-Level-Vereinbarungen, Warteschlangen und Eskalationsregeln besprochen. Schwerpunkte sind messbare Ziele und transparente Abläufe. Das Forum hilft, Supportprozesse zuverlässig und nachvollziehbar zu steuern.

### 9.3 Incident-, Problem- & Change-Management

**Slug:** `jira-service-management/jsm-incident-problem-change`

**Forum-Beschreibung:** Dieses Forum widmet sich den klassischen ITSM-Prozessen und deren Umsetzung in der Cloud. Diskutiert werden Vorlagen, Freigabeverfahren und Nachbereitung von Störungen. Praxisberichte aus IT-Abteilungen sind willkommen.

---

## 10. Confluence

**Slug:** `confluence`

**Kategorie-Beschreibung (1 Satz):** Wissensmanagement, Dokumentation und Teamseiten mit Confluence.

### 10.1 Confluence Spaces, Seiten & Vorlagen

**Slug:** `confluence/confluence-spaces-vorlagen`

**Forum-Beschreibung:** Dieses Forum behandelt die Gestaltung von Bereichen, Seitenstrukturen und Vorlagen. Es hilft, Wissen auffindbar und einheitlich zu dokumentieren. Mitglieder teilen Vorlagen für Besprechungsnotizen, Entscheidungen und Anleitungen.

### 10.2 Confluence Makros, Datenbanken & Whiteboards

**Slug:** `confluence/confluence-makros-datenbanken`

**Forum-Beschreibung:** Hier werden Makros, Tabellen, Datenbanken und Whiteboards besprochen. Schwerpunkte sind die Darstellung von Daten und die Zusammenarbeit in Echtzeit. Beispiele mit kurzer Erklärung helfen anderen beim Nachbauen.

### 10.3 Confluence & Jira im Zusammenspiel

**Slug:** `confluence/confluence-jira-integration`

**Forum-Beschreibung:** Dieses Forum zeigt, wie sich Dokumentation und Vorgangsverwaltung sinnvoll verbinden lassen. Besprochen werden Verlinkungen, eingebettete Berichte und gemeinsame Arbeitsabläufe. So entsteht ein durchgängiger Weg von der Idee bis zur Umsetzung.

---

## 11. Bitbucket

**Slug:** `bitbucket`

**Kategorie-Beschreibung (1 Satz):** Quellcodeverwaltung, Pull Requests und Pipelines mit Bitbucket Cloud.

### 11.1 Bitbucket Repositories & Workflows

**Slug:** `bitbucket/bitbucket-repositories`

**Forum-Beschreibung:** Dieses Forum behandelt Repositories, Branching-Modelle und Berechtigungen in Bitbucket. Mitglieder diskutieren sinnvolle Verzweigungsstrategien und Regeln für Zusammenführungen. Einsteiger finden hier Hilfe bei den ersten Schritten.

### 11.2 Bitbucket Pipelines & CI/CD

**Slug:** `bitbucket/bitbucket-pipelines`

**Forum-Beschreibung:** Hier geht es um Build- und Deployment-Pipelines, Caching, Umgebungsvariablen und Laufzeitumgebungen. Besprochen werden Fehlersuche und Laufzeitoptimierung. Bitte entfernt Zugangsdaten aus Konfigurationsbeispielen.

### 11.3 Pull Requests, Code-Review & Qualität

**Slug:** `bitbucket/bitbucket-pull-requests-review`

**Forum-Beschreibung:** Dieses Forum widmet sich einer guten Review-Kultur, Prüfregeln und Qualitätssicherung. Diskutiert werden Checklisten, Automatisierung und die Anbindung an Jira. Ziel ist, Änderungen nachvollziehbar und sicher in den Hauptzweig zu bringen.

---

## 12. Atlassian Rovo & KI in Atlassian

**Slug:** `atlassian-rovo-ki`

**Kategorie-Beschreibung (1 Satz):** KI-gestützte Suche, Agenten und Assistenz innerhalb der Atlassian-Produkte.

### 12.1 Rovo Suche & Wissensassistenz

**Slug:** `atlassian-rovo-ki/rovo-suche-wissen`

**Forum-Beschreibung:** Dieses Forum behandelt die Suche über verbundene Anwendungen und den Einsatz von KI-Assistenz für Unternehmenswissen. Schwerpunkte sind Datenquellen, Berechtigungen und die Qualität der Antworten. Mitglieder teilen, wie sie Wissen für Teams auffindbar machen.

### 12.2 Rovo Agenten & Automatisierung

**Slug:** `atlassian-rovo-ki/rovo-agenten-automatisierung`

**Forum-Beschreibung:** Hier werden eigene Agenten, Anweisungen und Einbindung in Arbeitsabläufe besprochen. Diskutiert werden sinnvolle Aufgabenzuschnitte und Kontrolle durch Menschen. Praxisbeispiele helfen, Potenziale und Grenzen zu erkennen.

### 12.3 KI in Jira & Confluence im Alltag

**Slug:** `atlassian-rovo-ki/atlassian-ki-alltag`

**Forum-Beschreibung:** Dieses Forum sammelt Erfahrungen mit KI-Funktionen in Vorgängen und Dokumentation. Besprochen werden Zusammenfassungen, Textvorschläge und Automatisierungen. Bitte benennt stets, welche Daten verarbeitet werden und wie der Datenschutz geregelt ist.

---

## 13. Atlassian Apps, Forge & Marketplace

**Slug:** `atlassian-forge-marketplace`

**Kategorie-Beschreibung (1 Satz):** Entwicklung, Veröffentlichung und Einsatz von Apps für Atlassian Cloud.

### 13.1 Forge App-Entwicklung

**Slug:** `atlassian-forge-marketplace/forge-app-entwicklung`

**Forum-Beschreibung:** Dieses Forum richtet sich an Entwickler, die Apps auf der Forge-Plattform bauen. Themen sind Manifest, Module, Berechtigungen, Speicher und Bereitstellung. Codebeispiele und Lösungen für typische Fehlermeldungen sind willkommen.

### 13.2 Marketplace-Apps auswählen & bewerten

**Slug:** `atlassian-forge-marketplace/atlassian-marketplace-apps`

**Forum-Beschreibung:** Hier diskutieren Mitglieder, welche Erweiterungen für Jira, Confluence und Bitbucket sinnvoll sind. Im Mittelpunkt stehen Funktionsumfang, Datenschutz und Wartung. Bitte begründet Empfehlungen sachlich und nennt eure Einsatzszenarien.

### 13.3 App-Sicherheit, Datenschutz & Veröffentlichung

**Slug:** `atlassian-forge-marketplace/atlassian-app-sicherheit`

**Forum-Beschreibung:** Dieses Forum widmet sich Sicherheitsanforderungen, Datenverarbeitung und Veröffentlichungsprozessen für Apps. Besprochen werden Prüfverfahren, Transparenz gegenüber Kunden und sichere Entwicklung. Es unterstützt Anbieter dabei, Vertrauen aufzubauen.

---

## 14. Slack

**Slug:** `slack`

**Kategorie-Beschreibung (1 Satz):** Kommunikation, Workflows und Integrationen in Slack.

### 14.1 Slack Grundlagen & Teamkommunikation

**Slug:** `slack/slack-grundlagen`

**Forum-Beschreibung:** Dieses Forum behandelt Kanäle, Threads, Benachrichtigungen und Kommunikationsregeln. Es hilft Teams, Nachrichten übersichtlich zu halten und Unterbrechungen zu reduzieren. Mitglieder teilen bewährte Kanalstrukturen.

### 14.2 Slack Workflows & Automatisierung

**Slug:** `slack/slack-workflows`

**Forum-Beschreibung:** Hier werden Workflow-Builder, Formulare und automatische Abläufe besprochen. Schwerpunkte sind wiederkehrende Aufgaben wie Genehmigungen und Statusmeldungen. Beispiele mit Auslöser und Ergebnis sind besonders hilfreich.

### 14.3 Slack Apps, Bots & API

**Slug:** `slack/slack-apps-bots-api`

**Forum-Beschreibung:** Dieses Forum richtet sich an Entwickler, die eigene Apps, Bots und Integrationen bauen. Themen sind Authentifizierung, Ereignisse, Befehle und Rate Limits. Bitte veröffentlicht keine Tokens oder geheimen Schlüssel.

---

## 15. Microsoft Teams

**Slug:** `microsoft-teams`

**Kategorie-Beschreibung (1 Satz):** Zusammenarbeit, Besprechungen und Anwendungen in Microsoft Teams.

### 15.1 Teams Besprechungen, Chat & Kanäle

**Slug:** `microsoft-teams/teams-besprechungen-chat`

**Forum-Beschreibung:** Dieses Forum behandelt Besprechungen, Chats, Kanäle und Benachrichtigungen. Es hilft, Zusammenarbeit klar zu strukturieren und Besprechungen effizient zu gestalten. Mitglieder teilen Vorgehen für hybride Teams.

### 15.2 Teams Apps, Tabs & Bots

**Slug:** `microsoft-teams/teams-apps-tabs-bots`

**Forum-Beschreibung:** Hier geht es um die Erweiterung von Teams durch Apps, Tabs und Bots. Besprochen werden Entwicklung, Bereitstellung und Berechtigungen. Praxisbeispiele für interne Werkzeuge sind willkommen.

### 15.3 Teams Administration & Richtlinien

**Slug:** `microsoft-teams/teams-administration-richtlinien`

**Forum-Beschreibung:** Dieses Forum richtet sich an Administratoren, die Richtlinien, Teamerstellung und Gastzugriff steuern. Diskutiert werden Lebenszyklus, Benennung und Governance. Ziel ist eine übersichtliche und sichere Teams-Umgebung.

---

## 16. SharePoint & OneDrive

**Slug:** `sharepoint-onedrive`

**Kategorie-Beschreibung (1 Satz):** Dokumentenablage, Intranet und Dateisynchronisierung im Microsoft-Umfeld.

### 16.1 SharePoint Sites, Listen & Bibliotheken

**Slug:** `sharepoint-onedrive/sharepoint-sites-listen`

**Forum-Beschreibung:** Dieses Forum behandelt Websites, Listen, Bibliotheken und Metadaten. Schwerpunkte sind eine klare Informationsarchitektur und gute Auffindbarkeit. Mitglieder teilen Strukturen, die sich im Alltag bewährt haben.

### 16.2 SharePoint Berechtigungen & Governance

**Slug:** `sharepoint-onedrive/sharepoint-berechtigungen`

**Forum-Beschreibung:** Hier werden Freigaben, Gruppen, Vererbung und externer Zugriff besprochen. Im Mittelpunkt stehen das Prinzip der minimalen Rechte und nachvollziehbare Kontrolle. Das Forum hilft, Berechtigungschaos zu vermeiden.

### 16.3 OneDrive Synchronisierung & Dateiverwaltung

**Slug:** `sharepoint-onedrive/onedrive-synchronisierung`

**Forum-Beschreibung:** Dieses Forum behandelt Synchronisierung, Ordnerumleitung, Wiederherstellung und Speicherverwaltung. Besprochen werden typische Fehlerbilder und deren Behebung. Auch Tipps für den sicheren Umgang mit großen Dateimengen sind willkommen.

---

## 17. Outlook, Exchange & Kalender

**Slug:** `outlook-exchange`

**Kategorie-Beschreibung (1 Satz):** E-Mail, Termine und Postfachverwaltung mit Outlook und Exchange Online.

### 17.1 Outlook Produktivität, Regeln & Suche

**Slug:** `outlook-exchange/outlook-produktivitaet`

**Forum-Beschreibung:** Dieses Forum behandelt Regeln, Kategorien, Suchordner und effiziente Postfachorganisation. Es hilft, die Flut an Nachrichten zu bewältigen. Mitglieder teilen ihre Routinen und Schnelltipps.

### 17.2 Exchange Online Administration

**Slug:** `outlook-exchange/exchange-online-admin`

**Forum-Beschreibung:** Hier geht es um Postfächer, Transportregeln, Freigaben und Aufbewahrung. Besprochen werden Konfiguration, Fehlersuche und Migration. Ein Schwerpunkt liegt auf sicherem und nachvollziehbarem Mailbetrieb.

### 17.3 E-Mail-Authentifizierung: SPF, DKIM & DMARC

**Slug:** `outlook-exchange/email-authentifizierung`

**Forum-Beschreibung:** Dieses Forum widmet sich der Absicherung von Domains gegen Missbrauch und der Zustellbarkeit von Nachrichten. Diskutiert werden schrittweise Einführung, Überwachung und typische Fehler. Erfahrungsberichte zu Hostern und Clouddiensten sind willkommen.

---

## 18. Office-Apps: Word, Excel, PowerPoint & OneNote

**Slug:** `office-apps`

**Kategorie-Beschreibung (1 Satz):** Produktivität mit den Microsoft-Office-Anwendungen in der Cloud.

### 18.1 Excel Formeln, Power Query & Automatisierung

**Slug:** `office-apps/excel-formeln-power-query`

**Forum-Beschreibung:** Dieses Forum behandelt Formeln, Tabellen, Power Query und Automatisierung in Excel. Besprochen werden Lösungswege für Auswertungen und Datenbereinigung. Bitte beschreibt Ausgangsdaten und gewünschtes Ergebnis möglichst genau.

### 18.2 Word & PowerPoint: Vorlagen, Design & Zusammenarbeit

**Slug:** `office-apps/word-powerpoint-vorlagen`

**Forum-Beschreibung:** Hier geht es um professionelle Dokumente und Präsentationen, von Vorlagen bis zu gemeinsamer Bearbeitung. Schwerpunkte sind Formatvorlagen, Layout und Barrierefreiheit. Mitglieder teilen Vorgehensweisen für konsistente Ergebnisse.

### 18.3 OneNote, Loop & Notizen im Team

**Slug:** `office-apps/onenote-loop-notizen`

**Forum-Beschreibung:** Dieses Forum behandelt digitale Notizen und gemeinsam genutzte Arbeitsbereiche. Diskutiert werden Strukturierung, Vorlagen und Einsatz in Projekten. Praxisbeispiele zeigen, wie Wissen im Team lebendig bleibt.

---

## 19. GitHub

**Slug:** `github`

**Kategorie-Beschreibung (1 Satz):** Zusammenarbeit, Automatisierung und Sicherheit auf GitHub.

### 19.1 GitHub Grundlagen, Organisationen & Repositories

**Slug:** `github/github-grundlagen`

**Forum-Beschreibung:** Dieses Forum erklärt Repositories, Organisationen, Teams und Berechtigungen. Einsteiger finden Hilfe bei ersten Schritten und Konventionen. Besprochen werden auch Branch-Schutzregeln und gute Projektstrukturen.

### 19.2 GitHub Actions & Automatisierung

**Slug:** `github/github-actions`

**Forum-Beschreibung:** Hier geht es um Workflows, Runner, Geheimnisse und wiederverwendbare Abläufe. Besprochen werden Fehlersuche, Laufzeit und sichere Konfiguration. Bitte veröffentlicht keine geheimen Werte in Beispielen.

### 19.3 GitHub Copilot & Entwicklerproduktivität

**Slug:** `github/github-copilot`

**Forum-Beschreibung:** Dieses Forum behandelt den Einsatz von KI-Assistenz beim Programmieren. Diskutiert werden Arbeitsweisen, Qualitätssicherung und Grenzen der Vorschläge. Mitglieder teilen, wie sie generierten Code prüfen und sicher einsetzen.

---

## 20. GitLab

**Slug:** `gitlab`

**Kategorie-Beschreibung (1 Satz):** Quellcodeverwaltung, CI/CD und DevSecOps mit GitLab.

### 20.1 GitLab Grundlagen & Projektverwaltung

**Slug:** `gitlab/gitlab-grundlagen`

**Forum-Beschreibung:** Dieses Forum behandelt Gruppen, Projekte, Merge Requests und Berechtigungen. Es unterstützt Einsteiger und Umsteiger bei der Organisation ihrer Projekte. Mitglieder tauschen Erfahrungen zu Selbstbetrieb und Cloud-Nutzung aus.

### 20.2 GitLab CI/CD Pipelines & Runner

**Slug:** `gitlab/gitlab-ci-cd`

**Forum-Beschreibung:** Hier werden Pipeline-Konfigurationen, Runner, Artefakte und Umgebungen besprochen. Schwerpunkte sind Stabilität, Geschwindigkeit und Wiederverwendbarkeit. Beispiele mit kommentierter Konfiguration sind willkommen.

### 20.3 GitLab Sicherheit & DevSecOps

**Slug:** `gitlab/gitlab-devsecops`

**Forum-Beschreibung:** Dieses Forum widmet sich Sicherheitsprüfungen, Abhängigkeitsanalysen und Richtlinien in der Lieferkette. Diskutiert werden sinnvolle Prüfschritte und der Umgang mit Befunden. Ziel ist, Sicherheit früh in den Entwicklungsprozess einzubinden.

---

## 21. DevOps & CI/CD Praxis

**Slug:** `devops-ci-cd`

**Kategorie-Beschreibung (1 Satz):** Plattformübergreifende Methoden für Build, Test und Auslieferung.

### 21.1 Pipeline-Design & Release-Strategien

**Slug:** `devops-ci-cd/pipeline-design-releases`

**Forum-Beschreibung:** Dieses Forum behandelt Aufbau und Gestaltung von Auslieferungsprozessen. Besprochen werden Blue-Green-Bereitstellung, Feature-Schalter und Rückrollverfahren. Mitglieder vergleichen Strategien für unterschiedliche Teamgrößen.

### 21.2 Testautomatisierung & Qualitätssicherung

**Slug:** `devops-ci-cd/testautomatisierung-qualitaet`

**Forum-Beschreibung:** Hier geht es um automatisierte Tests, Testdaten und Qualitätskennzahlen. Diskutiert werden sinnvolle Testpyramiden und stabile Testumgebungen. Praxisberichte helfen, Testaufwand und Nutzen abzuwägen.

### 21.3 Plattform Engineering & Entwicklerportale

**Slug:** `devops-ci-cd/plattform-engineering`

**Forum-Beschreibung:** Dieses Forum widmet sich internen Entwicklerplattformen und wiederverwendbaren Bausteinen. Besprochen werden Self-Service, Standards und Betriebsmodelle. Ziel ist, Teams schneller und sicherer arbeiten zu lassen.

---

## 22. Infrastructure as Code

**Slug:** `infrastructure-as-code`

**Kategorie-Beschreibung (1 Satz):** Infrastruktur als versionierter, wiederholbarer Code.

### 22.1 Terraform & OpenTofu

**Slug:** `infrastructure-as-code/terraform-opentofu`

**Forum-Beschreibung:** Dieses Forum behandelt Module, Zustandsverwaltung und Aufbau großer Konfigurationen. Besprochen werden Fehlersuche, Testverfahren und Teamarbeit. Mitglieder teilen Muster für mehrere Umgebungen.

### 22.2 AWS CloudFormation, CDK & Azure Bicep

**Slug:** `infrastructure-as-code/cloudformation-cdk-bicep`

**Forum-Beschreibung:** Hier werden native Werkzeuge der Cloud-Anbieter verglichen und besprochen. Schwerpunkte sind Vorlagen, Parameter und sichere Bereitstellung. Erfahrungsberichte helfen bei der Werkzeugwahl.

### 22.3 Konfigurationsmanagement & GitOps

**Slug:** `infrastructure-as-code/gitops-konfigurationsmanagement`

**Forum-Beschreibung:** Dieses Forum widmet sich deklarativen Abläufen, Abweichungserkennung und Änderungsfreigaben über Versionskontrolle. Diskutiert werden Werkzeuge, Rollen und Nachvollziehbarkeit. Ziel sind reproduzierbare und auditierbare Umgebungen.

---

## 23. Container, Kubernetes & Cloud-Native

**Slug:** `container-kubernetes`

**Kategorie-Beschreibung (1 Satz):** Containerisierte Anwendungen und moderne Betriebsmodelle.

### 23.1 Docker & Container-Grundlagen

**Slug:** `container-kubernetes/docker-container-grundlagen`

**Forum-Beschreibung:** Dieses Forum erklärt Images, Container, Netzwerke und Speicher. Einsteiger erhalten Hilfe bei Dockerfiles und lokalen Entwicklungsumgebungen. Besprochen werden auch Grundlagen sicherer Images.

### 23.2 Kubernetes: EKS, AKS & GKE

**Slug:** `container-kubernetes/kubernetes-eks-aks-gke`

**Forum-Beschreibung:** Hier werden verwaltete Kubernetes-Dienste der großen Anbieter verglichen und besprochen. Themen sind Betrieb, Skalierung, Netzwerk und Aktualisierung. Mitglieder teilen Erfahrungen aus Produktionsumgebungen.

### 23.3 Helm, Service Mesh & Cluster-Sicherheit

**Slug:** `container-kubernetes/helm-service-mesh-sicherheit`

**Forum-Beschreibung:** Dieses Forum behandelt Paketierung, Kommunikation zwischen Diensten und Härtung von Clustern. Besprochen werden Richtlinien, Geheimnisse und Zugriffskontrolle. Ziel ist ein nachvollziehbarer und sicherer Clusterbetrieb.

---

## 24. Serverless & Cloud-Architektur

**Slug:** `serverless-architektur`

**Kategorie-Beschreibung (1 Satz):** Entwurfsmuster und Entscheidungen für moderne Cloud-Anwendungen.

### 24.1 Serverlose Muster & Ereignisarchitekturen

**Slug:** `serverless-architektur/serverless-muster`

**Forum-Beschreibung:** Dieses Forum behandelt ereignisgesteuerte Entwürfe, Warteschlangen und Orchestrierung. Besprochen werden Vor- und Nachteile gegenüber klassischen Servern. Beispiele aus Produktivsystemen helfen bei der Einordnung.

### 24.2 Microservices, Domänen & Schnittstellen

**Slug:** `serverless-architektur/microservices-domaenen`

**Forum-Beschreibung:** Hier geht es um Schnitt von Diensten, Datenhoheit und Kommunikation. Diskutiert werden Konsistenz, Versionierung und Betrieb. Mitglieder teilen auch Erfahrungen mit Rückschritten zu einfacheren Architekturen.

### 24.3 Multi-Cloud & Anbieterunabhängigkeit

**Slug:** `serverless-architektur/multi-cloud-strategie`

**Forum-Beschreibung:** Dieses Forum widmet sich Strategien für mehrere Cloud-Anbieter und dem Umgang mit Abhängigkeiten. Besprochen werden Kosten, Komplexität und Portabilität. Ziel ist eine nüchterne, praxisnahe Abwägung.

---

## 25. APIs, Webhooks & Schnittstellen

**Slug:** `apis-webhooks`

**Kategorie-Beschreibung (1 Satz):** Entwurf, Absicherung und Nutzung von Schnittstellen.

### 25.1 REST-APIs, OpenAPI & Design

**Slug:** `apis-webhooks/rest-api-openapi`

**Forum-Beschreibung:** Dieses Forum behandelt Schnittstellenentwurf, Versionierung und Dokumentation. Besprochen werden Benennung, Fehlerbehandlung und Seitenumbruch. Mitglieder teilen Richtlinien für konsistente APIs.

### 25.2 Webhooks, Ereignisse & Zuverlässigkeit

**Slug:** `apis-webhooks/webhooks-ereignisse`

**Forum-Beschreibung:** Hier geht es um Signaturprüfung, Wiederholungen und idempotente Verarbeitung. Diskutiert werden sichere Empfänger und Fehleranalyse. Praxisbeispiele aus verschiedenen Plattformen sind willkommen.

### 25.3 OAuth, Tokens & API-Sicherheit

**Slug:** `apis-webhooks/oauth-tokens-api-sicherheit`

**Forum-Beschreibung:** Dieses Forum widmet sich Authentifizierung, Autorisierung und sicherem Umgang mit Zugangsdaten. Besprochen werden Gültigkeit, Rotation und minimale Rechte. Bitte teilt niemals echte Tokens oder Schlüssel.

---

## 26. Power Automate

**Slug:** `power-automate`

**Kategorie-Beschreibung (1 Satz):** Automatisierte Arbeitsabläufe mit Power Automate.

### 26.1 Power Automate Grundlagen & Cloud-Flows

**Slug:** `power-automate/power-automate-grundlagen`

**Forum-Beschreibung:** Dieses Forum erklärt Auslöser, Aktionen, Bedingungen und Schleifen. Einsteiger finden Hilfe beim Aufbau erster Abläufe. Mitglieder teilen einfache, nützliche Vorlagen für den Büroalltag.

### 26.2 Genehmigungen, Formulare & Teams-Workflows

**Slug:** `power-automate/power-automate-genehmigungen`

**Forum-Beschreibung:** Hier werden Genehmigungsprozesse, Formulare und Benachrichtigungen in Teams und Outlook besprochen. Schwerpunkte sind klare Zuständigkeiten und Nachvollziehbarkeit. Beispiele mit Ablaufbeschreibung sind willkommen.

### 26.3 Power Automate Desktop, Fehlerbehandlung & Governance

**Slug:** `power-automate/power-automate-desktop-governance`

**Forum-Beschreibung:** Dieses Forum widmet sich Desktop-Abläufen, Fehlerbehandlung und Verwaltung von Umgebungen. Diskutiert werden Lizenzen, Verbindungen und Datenverlustrichtlinien. Ziel sind stabile und kontrollierbare Automatisierungen.

---

## 27. Power Apps & Dataverse

**Slug:** `power-apps-dataverse`

**Kategorie-Beschreibung (1 Satz):** Low-Code-Anwendungen und Datenmodelle mit der Power Platform.

### 27.1 Canvas-Apps & Benutzeroberflächen

**Slug:** `power-apps-dataverse/power-apps-canvas`

**Forum-Beschreibung:** Dieses Forum behandelt den Entwurf von Canvas-Apps, Formeln und Bedienkonzepten. Besprochen werden Leistung, Barrierefreiheit und Wiederverwendung. Mitglieder teilen Komponenten und Gestaltungsmuster.

### 27.2 Model-driven Apps & Dataverse-Modellierung

**Slug:** `power-apps-dataverse/power-apps-model-driven`

**Forum-Beschreibung:** Hier geht es um Tabellen, Beziehungen, Sicherheitsrollen und Geschäftsregeln. Diskutiert werden saubere Datenmodelle und Berechtigungen. Das Forum hilft, Anwendungen wartbar aufzubauen.

### 27.3 Power Platform ALM & Lösungsverwaltung

**Slug:** `power-apps-dataverse/power-platform-alm`

**Forum-Beschreibung:** Dieses Forum widmet sich Lösungen, Umgebungen und Bereitstellungsprozessen. Besprochen werden Versionierung, Tests und Übergabe in die Produktion. Ziel ist ein professioneller Lebenszyklus für Low-Code-Anwendungen.

---

## 28. Power BI & Datenvisualisierung

**Slug:** `power-bi`

**Kategorie-Beschreibung (1 Satz):** Datenmodelle, Berichte und Dashboards mit Power BI.

### 28.1 Power BI Einstieg & Berichtsgestaltung

**Slug:** `power-bi/power-bi-einstieg`

**Forum-Beschreibung:** Dieses Forum erklärt Datenimport, Visualisierungen und Gestaltung verständlicher Berichte. Einsteiger finden Hilfe bei ersten Dashboards. Mitglieder teilen Gestaltungsprinzipien für klare Aussagen.

### 28.2 DAX, Datenmodelle & Performance

**Slug:** `power-bi/power-bi-dax-modelle`

**Forum-Beschreibung:** Hier werden Kennzahlenberechnungen, Sternschemata und Abfrageoptimierung besprochen. Schwerpunkte sind korrekte Ergebnisse und schnelle Berichte. Beispiele mit Beschreibung des Datenmodells sind willkommen.

### 28.3 Power BI Service, Freigabe & Governance

**Slug:** `power-bi/power-bi-service-governance`

**Forum-Beschreibung:** Dieses Forum behandelt Arbeitsbereiche, Aktualisierung, Rollen und Zeilensicherheit. Diskutiert werden sichere Freigabe und Verwaltung im Unternehmen. Ziel ist, Daten sinnvoll und kontrolliert bereitzustellen.

---

## 29. Microsoft Copilot & Copilot Studio

**Slug:** `microsoft-copilot`

**Kategorie-Beschreibung (1 Satz):** KI-Assistenz und eigene Agenten im Microsoft-Umfeld.

### 29.1 Microsoft 365 Copilot im Arbeitsalltag

**Slug:** `microsoft-copilot/m365-copilot-alltag`

**Forum-Beschreibung:** Dieses Forum sammelt Erfahrungen mit KI-Assistenz in Textverarbeitung, Tabellen, Präsentationen und Besprechungen. Besprochen werden wirksame Anfragen und realistische Erwartungen. Mitglieder teilen Anwendungsfälle mit messbarem Nutzen.

### 29.2 Copilot Studio: Agenten & Themen

**Slug:** `microsoft-copilot/copilot-studio-agenten`

**Forum-Beschreibung:** Hier geht es um den Bau eigener Agenten mit Wissensquellen, Aktionen und Auslösern. Diskutiert werden Aufbau, Tests und Veröffentlichung. Praxisbeispiele helfen, Fehler frühzeitig zu vermeiden.

### 29.3 Copilot Governance, Datenschutz & Berechtigungen

**Slug:** `microsoft-copilot/copilot-governance`

**Forum-Beschreibung:** Dieses Forum widmet sich sicherer Einführung und Steuerung von KI-Assistenz. Besprochen werden Berechtigungen, Schutz vertraulicher Inhalte und Nachweise. Ziel ist ein verantwortungsvoller und rechtskonformer Einsatz.

---

## 30. Gemini & Google KI

**Slug:** `gemini-google-ki`

**Kategorie-Beschreibung (1 Satz):** Generative KI und Werkzeuge aus dem Google-Umfeld.

### 30.1 Gemini im Alltag & in Workspace

**Slug:** `gemini-google-ki/gemini-alltag-workspace`

**Forum-Beschreibung:** Dieses Forum behandelt den Einsatz von Gemini in Dokumenten, E-Mails und Besprechungen. Besprochen werden Anfragen, Qualität der Ergebnisse und Grenzen. Mitglieder teilen erprobte Arbeitsweisen.

### 30.2 Vertex AI & KI-Entwicklung auf Google Cloud

**Slug:** `gemini-google-ki/vertex-ai-entwicklung`

**Forum-Beschreibung:** Hier geht es um Modelle, Bewertung, Bereitstellung und Anbindung an eigene Daten. Diskutiert werden Architektur, Kosten und Betrieb. Beispiele mit Code sind willkommen, sofern keine Zugangsdaten enthalten sind.

### 30.3 Gemini API, Agenten & Automatisierung

**Slug:** `gemini-google-ki/gemini-api-agenten`

**Forum-Beschreibung:** Dieses Forum widmet sich der Nutzung der Schnittstelle, Werkzeugaufrufen und Agenten-Abläufen. Besprochen werden Eingabegestaltung, Kontext und sichere Anbindung. Ziel ist, belastbare KI-Anwendungen zu entwickeln.

---

## 31. Amazon Bedrock & KI auf AWS

**Slug:** `aws-ki-bedrock`

**Kategorie-Beschreibung (1 Satz):** Generative KI und maschinelles Lernen in der Amazon-Cloud.

### 31.1 Amazon Bedrock & Foundation Models

**Slug:** `aws-ki-bedrock/bedrock-foundation-models`

**Forum-Beschreibung:** Dieses Forum behandelt den Zugriff auf Modelle, Leitplanken und Anbindung eigener Daten. Besprochen werden Auswahl, Kosten und Qualität. Mitglieder vergleichen Einsatzszenarien und Erfahrungen.

### 31.2 SageMaker & Machine-Learning-Betrieb

**Slug:** `aws-ki-bedrock/sagemaker-ml-betrieb`

**Forum-Beschreibung:** Hier geht es um Training, Bereitstellung und Überwachung von Modellen. Diskutiert werden Pipelines, Versionierung und Kosten. Das Forum richtet sich an Datenwissenschaftler und Ingenieure.

### 31.3 RAG, Wissensdatenbanken & KI-Agenten auf AWS

**Slug:** `aws-ki-bedrock/aws-rag-agenten`

**Forum-Beschreibung:** Dieses Forum widmet sich Abrufverfahren, Vektorspeichern und agentischen Abläufen. Besprochen werden Datenaufbereitung, Antwortqualität und Sicherheit. Praxisberichte helfen bei der Architekturwahl.

---

## 32. Azure AI & Microsoft KI-Dienste

**Slug:** `azure-ai`

**Kategorie-Beschreibung (1 Satz):** KI-Dienste und Modelle in der Microsoft-Cloud.

### 32.1 Azure OpenAI & Modellnutzung

**Slug:** `azure-ai/azure-openai-modelle`

**Forum-Beschreibung:** Dieses Forum behandelt Bereitstellung, Kontingente und sichere Nutzung von Sprachmodellen in Azure. Besprochen werden Kosten, Latenz und Inhaltsfilter. Mitglieder teilen Erfahrungen aus Projekten.

### 32.2 Azure AI Search, RAG & Wissensanbindung

**Slug:** `azure-ai/azure-ai-search-rag`

**Forum-Beschreibung:** Hier geht es um Indizes, Vektorsuche und Anbindung eigener Dokumente an KI-Anwendungen. Diskutiert werden Datenqualität und Berechtigungen. Beispiele mit Architekturskizze sind willkommen.

### 32.3 Azure KI-Agenten & Orchestrierung

**Slug:** `azure-ai/azure-ki-agenten`

**Forum-Beschreibung:** Dieses Forum widmet sich Agenten, Werkzeugen und Orchestrierung in Azure. Besprochen werden Aufbau, Tests und Überwachung. Ziel ist, Agenten kontrolliert und nachvollziehbar zu betreiben.

---

## 33. KI-Agenten & Agentic Workflows

**Slug:** `ki-agenten`

**Kategorie-Beschreibung (1 Satz):** Autonome und halbautonome KI-Systeme, die Aufgaben planen und ausführen.

### 33.1 Agenten-Architekturen & Frameworks

**Slug:** `ki-agenten/agenten-architekturen`

**Forum-Beschreibung:** Dieses Forum behandelt Planung, Gedächtnis, Werkzeuge und Zusammenspiel mehrerer Agenten. Besprochen werden Frameworks und Entwurfsmuster. Mitglieder vergleichen Ansätze anhand konkreter Aufgaben.

### 33.2 Agenten-Sicherheit, Kontrolle & Freigaben

**Slug:** `ki-agenten/agenten-sicherheit`

**Forum-Beschreibung:** Hier geht es um minimale Rechte, Freigabeschritte durch Menschen und Protokollierung. Diskutiert werden Risiken wie Prompt-Injection und unbeabsichtigte Aktionen. Ziel ist ein sicherer Einsatz in Unternehmensumgebungen.

### 33.3 Praxisprojekte & Agenten-Vorlagen

**Slug:** `ki-agenten/agenten-praxisprojekte`

**Forum-Beschreibung:** Dieses Forum sammelt funktionierende Beispiele und wiederverwendbare Vorlagen. Mitglieder beschreiben Aufgabe, Aufbau und Ergebnis. Auch gescheiterte Versuche sind willkommen, da sie anderen Zeit sparen.

---

## 34. Model Context Protocol (MCP) & Connectors

**Slug:** `mcp-connectors`

**Kategorie-Beschreibung (1 Satz):** Anbindung von KI-Clients an Werkzeuge und Datenquellen über MCP und Konnektoren.

### 34.1 MCP Grundlagen & Server-Entwicklung

**Slug:** `mcp-connectors/mcp-grundlagen`

**Forum-Beschreibung:** Dieses Forum erklärt das Protokoll, Werkzeuge, Ressourcen und den Aufbau eigener Server. Einsteiger finden Hilfe bei ersten Implementierungen. Besprochen werden auch Transportarten und Tests.

### 34.2 MCP-Sicherheit, Authentifizierung & Berechtigungen

**Slug:** `mcp-connectors/mcp-sicherheit`

**Forum-Beschreibung:** Hier geht es um Zugriffskontrolle, Token-Verwaltung und den Schutz vor Missbrauch. Diskutiert werden nur lesende versus schreibende Werkzeuge und Freigabeprozesse. Bitte teilt niemals echte Zugangsdaten.

### 34.3 Connector-Katalog, Bewertung & Empfehlungen

**Slug:** `mcp-connectors/mcp-connector-katalog`

**Forum-Beschreibung:** Dieses Forum widmet sich der Auswahl und Bewertung von Konnektoren und Servern. Besprochen werden Qualität, Pflege und Datenschutz. Mitglieder teilen Empfehlungen mit nachvollziehbarer Begründung.

---

## 35. AI-Automation & No-Code-Workflows

**Slug:** `ai-automation-no-code`

**Kategorie-Beschreibung (1 Satz):** Automatisierung von Geschäftsprozessen mit KI und No-Code-Werkzeugen.

### 35.1 KI-gestützte Prozessautomatisierung

**Slug:** `ai-automation-no-code/ki-prozessautomatisierung`

**Forum-Beschreibung:** Dieses Forum behandelt Klassifizierung, Zusammenfassung und Datenextraktion in automatisierten Abläufen. Besprochen werden Qualität, Kosten und Kontrollpunkte. Mitglieder teilen Fälle aus Verwaltung, Vertrieb und Support.

### 35.2 Workflow-Vorlagen & Best Practices

**Slug:** `ai-automation-no-code/workflow-vorlagen`

**Forum-Beschreibung:** Hier werden bewährte Abläufe gesammelt und dokumentiert. Schwerpunkte sind Lesbarkeit, Fehlerbehandlung und Wartung. Vorlagen sollten Zweck, Voraussetzungen und Grenzen benennen.

### 35.3 ROI, Risiken & Einführung von Automatisierung

**Slug:** `ai-automation-no-code/automatisierung-roi-risiken`

**Forum-Beschreibung:** Dieses Forum widmet sich Nutzenbewertung, Änderungsmanagement und Risiken. Diskutiert werden Kennzahlen und sinnvolle Pilotprojekte. Ziel ist, Automatisierung nachhaltig und realistisch einzuführen.

---

## 36. Prompt Engineering & Kontextdesign

**Slug:** `prompt-engineering`

**Kategorie-Beschreibung (1 Satz):** Wirksame Anweisungen und Kontextgestaltung für KI-Systeme.

### 36.1 Prompt-Grundlagen & Techniken

**Slug:** `prompt-engineering/prompt-grundlagen`

**Forum-Beschreibung:** Dieses Forum erklärt Aufbau, Rollen, Beispiele und Formatvorgaben für Anweisungen. Einsteiger lernen, wie Ergebnisse präziser werden. Mitglieder teilen Techniken mit nachvollziehbaren Vorher-Nachher-Vergleichen.

### 36.2 Prompt-Bibliothek nach Fachbereichen

**Slug:** `prompt-engineering/prompt-bibliothek`

**Forum-Beschreibung:** Hier sammeln Mitglieder erprobte Anweisungen für Marketing, IT, Personal, Recht und weitere Bereiche. Jeder Beitrag nennt Zweck, Eingaben und Hinweise zur Prüfung. Bitte keine vertraulichen Daten in Beispielen.

### 36.3 Systemanweisungen, Evaluation & Qualitätssicherung

**Slug:** `prompt-engineering/prompt-evaluation`

**Forum-Beschreibung:** Dieses Forum widmet sich Systemanweisungen, Testfällen und Bewertung von Antworten. Besprochen werden Messverfahren und Regressionstests. Ziel sind reproduzierbare und verlässliche Ergebnisse.

---

## 37. Integrationsplattformen & iPaaS

**Slug:** `integrationsplattformen`

**Kategorie-Beschreibung (1 Satz):** Anbindung von Anwendungen über Integrationsplattformen und Automatisierungsdienste.

### 37.1 Azure Logic Apps, EventBridge & Cloud-Integration

**Slug:** `integrationsplattformen/cloud-integration-dienste`

**Forum-Beschreibung:** Dieses Forum vergleicht Integrationsdienste der großen Anbieter. Besprochen werden Konnektoren, Ereignisse und Betrieb. Mitglieder teilen Architekturmuster für stabile Verbindungen.

### 37.2 Zapier, Make & n8n im Vergleich

**Slug:** `integrationsplattformen/zapier-make-n8n`

**Forum-Beschreibung:** Hier werden Automatisierungsplattformen nach Funktionsumfang, Kosten und Datenschutz verglichen. Diskutiert werden Selbstbetrieb und Cloud-Nutzung. Praxisberichte helfen bei der Werkzeugwahl.

### 37.3 Datenabgleich, Fehlerbehandlung & Überwachung

**Slug:** `integrationsplattformen/integration-fehlerbehandlung`

**Forum-Beschreibung:** Dieses Forum widmet sich Wiederholungen, Fehlerwarteschlangen und Überwachung von Schnittstellen. Besprochen werden Protokollierung und Alarmierung. Ziel sind robuste Integrationen im Dauerbetrieb.

---

## 38. Cloud-Sicherheit & Zero Trust

**Slug:** `cloud-sicherheit`

**Kategorie-Beschreibung (1 Satz):** Schutz von Cloud-Umgebungen nach dem Prinzip Security by Design.

### 38.1 Cloud-Sicherheitsgrundlagen & Shared Responsibility

**Slug:** `cloud-sicherheit/cloud-sicherheit-grundlagen`

**Forum-Beschreibung:** Dieses Forum erklärt das Modell der geteilten Verantwortung und grundlegende Schutzmaßnahmen. Besprochen werden Konfiguration, Verschlüsselung und Protokollierung. Es richtet sich an Einsteiger und Fortgeschrittene.

### 38.2 Zero Trust & Netzwerksegmentierung

**Slug:** `cloud-sicherheit/zero-trust-segmentierung`

**Forum-Beschreibung:** Hier geht es um Zugriff nach dem Prinzip der minimalen Rechte, Mikrosegmentierung und kontinuierliche Prüfung. Diskutiert werden Umsetzungsschritte. Erfahrungsberichte zeigen, wie Zero Trust schrittweise gelingt.

### 38.3 Schwachstellen, Hardening & Incident Response

**Slug:** `cloud-sicherheit/hardening-incident-response`

**Forum-Beschreibung:** Dieses Forum widmet sich Härtung, Schwachstellenmanagement und Reaktion auf Sicherheitsvorfälle. Besprochen werden Abläufe, Übungen und Nachbereitung. Bitte veröffentlicht keine ausnutzbaren Details zu fremden Systemen.

---

## 39. Identität & Zugriff (IAM)

**Slug:** `identitaet-zugriff`

**Kategorie-Beschreibung (1 Satz):** Verwaltung von Identitäten, Rollen und Zugriffsrechten.

### 39.1 Microsoft Entra ID & Conditional Access

**Slug:** `identitaet-zugriff/entra-id-conditional-access`

**Forum-Beschreibung:** Dieses Forum behandelt Benutzer, Gruppen, Anwendungen und Zugriffsrichtlinien. Besprochen werden Mehrfaktor-Anmeldung und Notfallkonten. Mitglieder teilen Richtlinienmuster mit Hinweisen zur sicheren Einführung.

### 39.2 AWS IAM & Google Cloud IAM

**Slug:** `identitaet-zugriff/aws-gcp-iam`

**Forum-Beschreibung:** Hier werden Rollen, Richtlinien und Dienstkonten der beiden Anbieter verglichen. Diskutiert werden minimale Rechte und Auswertung von Berechtigungen. Das Forum hilft, Rechtevergabe nachvollziehbar zu gestalten.

### 39.3 Single Sign-On, Passkeys & Föderation

**Slug:** `identitaet-zugriff/sso-passkeys-foederation`

**Forum-Beschreibung:** Dieses Forum widmet sich Anmeldeverfahren wie SAML, OIDC und passwortlosen Methoden. Besprochen werden Einführung und Fallback-Szenarien. Ziel ist eine sichere und komfortable Anmeldung.

---

## 40. Microsoft Defender, Sentinel & Purview

**Slug:** `defender-sentinel-purview`

**Kategorie-Beschreibung (1 Satz):** Sicherheits- und Datenschutzwerkzeuge im Microsoft-Umfeld.

### 40.1 Defender XDR & Endpunktschutz

**Slug:** `defender-sentinel-purview/defender-xdr`

**Forum-Beschreibung:** Dieses Forum behandelt Erkennung, Untersuchung und Reaktion auf Bedrohungen. Besprochen werden Richtlinien, Warnungen und Jagdabfragen. Mitglieder teilen Erfahrungen zur Auswertung von Vorfällen.

### 40.2 Microsoft Sentinel & Log-Analyse

**Slug:** `defender-sentinel-purview/sentinel-log-analyse`

**Forum-Beschreibung:** Hier geht es um SIEM, Datenkonnektoren, Analyseregeln und Automatisierung. Diskutiert werden KQL-Abfragen und Kosten der Datenaufnahme. Beispiele mit Erklärung sind willkommen.

### 40.3 Microsoft Purview: Datenklassifizierung & DLP

**Slug:** `defender-sentinel-purview/purview-klassifizierung-dlp`

**Forum-Beschreibung:** Dieses Forum widmet sich Vertraulichkeitsbezeichnungen, Aufbewahrung und Datenverlustprävention. Besprochen werden Richtlinien, Tests und Migration von Altlösungen. Ziel ist der kontrollierte Schutz sensibler Informationen.

---

## 41. Compliance, DSGVO & EU-KI-Verordnung

**Slug:** `compliance-dsgvo-ki`

**Kategorie-Beschreibung (1 Satz):** Rechtliche und organisatorische Anforderungen an Cloud- und KI-Einsatz in Europa.

### 41.1 DSGVO & Datenschutz in der Cloud

**Slug:** `compliance-dsgvo-ki/dsgvo-cloud`

**Forum-Beschreibung:** Dieses Forum behandelt Auftragsverarbeitung, Datenübermittlung und Betroffenenrechte im Cloud-Kontext. Es dient dem Erfahrungsaustausch und ersetzt keine Rechtsberatung. Bitte verweist auf offizielle Quellen.

### 41.2 EU-KI-Verordnung & KI-Governance

**Slug:** `compliance-dsgvo-ki/eu-ki-verordnung`

**Forum-Beschreibung:** Hier werden Pflichten, Risikoklassen und Transparenzanforderungen besprochen. Diskutiert werden praktische Schritte zur Umsetzung in Organisationen. Beiträge sind Orientierung und keine Rechtsberatung.

### 41.3 Audit, Zertifizierung & Nachweise

**Slug:** `compliance-dsgvo-ki/audit-zertifizierung`

**Forum-Beschreibung:** Dieses Forum widmet sich Normen, Prüfungen und Nachweisführung, etwa zu Informationssicherheit. Besprochen werden Vorbereitung und Dokumentation. Erfahrungsberichte helfen, Aufwand realistisch einzuschätzen.

---

## 42. Datenplattformen & Datenbanken

**Slug:** `datenplattformen`

**Kategorie-Beschreibung (1 Satz):** Speicherung, Verarbeitung und Analyse von Daten in der Cloud.

### 42.1 Relationale & NoSQL-Datenbanken in der Cloud

**Slug:** `datenplattformen/cloud-datenbanken`

**Forum-Beschreibung:** Dieses Forum behandelt verwaltete Datenbanken wie Amazon RDS, Azure SQL und Cloud SQL sowie NoSQL-Dienste. Besprochen werden Auswahl, Sicherung und Leistung. Mitglieder teilen Erfahrungen aus Betrieb und Migration.

### 42.2 Data Warehouse, Lakehouse & Microsoft Fabric

**Slug:** `datenplattformen/data-warehouse-lakehouse`

**Forum-Beschreibung:** Hier geht es um analytische Plattformen, Datenmodelle und Verarbeitung großer Datenmengen. Diskutiert werden Architekturen und Kosten. Vergleiche zwischen Anbietern sind willkommen, sofern sie sachlich begründet sind.

### 42.3 Datenqualität, Katalog & Governance

**Slug:** `datenplattformen/datenqualitaet-governance`

**Forum-Beschreibung:** Dieses Forum widmet sich Herkunftsnachweisen, Katalogen und Qualitätsregeln. Besprochen werden Zuständigkeiten und Werkzeuge. Ziel sind verlässliche Daten als Grundlage für Entscheidungen.

---

## 43. Cloud-Kosten & FinOps

**Slug:** `finops`

**Kategorie-Beschreibung (1 Satz):** Transparenz, Steuerung und Optimierung von Cloud-Ausgaben.

### 43.1 Kostenanalyse & Budgets

**Slug:** `finops/kostenanalyse-budgets`

**Forum-Beschreibung:** Dieses Forum behandelt Kostenzuordnung, Budgets und Warnungen. Besprochen werden Tagging und Berichte. Mitglieder teilen Vorgehen, um Überraschungen auf der Rechnung zu vermeiden.

### 43.2 Rightsizing, Reservierungen & Sparpläne

**Slug:** `finops/rightsizing-reservierungen`

**Forum-Beschreibung:** Hier geht es um passende Dimensionierung und Preismodelle der Anbieter. Diskutiert werden Risiken langfristiger Bindungen. Beispiele mit Rechenweg sind willkommen.

### 43.3 FinOps-Kultur & Zusammenarbeit

**Slug:** `finops/finops-kultur`

**Forum-Beschreibung:** Dieses Forum widmet sich Rollen, Prozessen und Zusammenarbeit zwischen Technik und Finanzen. Besprochen werden Kennzahlen und Verantwortlichkeiten. Ziel ist eine dauerhafte Kostenkultur.

---

## 44. Monitoring, Observability & Betrieb

**Slug:** `observability-betrieb`

**Kategorie-Beschreibung (1 Satz):** Überwachung, Fehleranalyse und stabiler Betrieb von Cloud-Systemen.

### 44.1 Metriken, Logs & Traces

**Slug:** `observability-betrieb/metriken-logs-traces`

**Forum-Beschreibung:** Dieses Forum behandelt Telemetrie und deren Auswertung. Besprochen werden Werkzeuge der Anbieter sowie offene Standards. Mitglieder teilen Dashboards und Abfragen.

### 44.2 Alarmierung, SLOs & Bereitschaftsdienst

**Slug:** `observability-betrieb/alarmierung-slos`

**Forum-Beschreibung:** Hier geht es um sinnvolle Alarme, Service-Level-Ziele und Bereitschaftsorganisation. Diskutiert werden Alarmmüdigkeit und Eskalation. Praxisbeispiele helfen, Störungen schneller zu beheben.

### 44.3 Backup, Notfallwiederherstellung & Resilienz

**Slug:** `observability-betrieb/backup-disaster-recovery`

**Forum-Beschreibung:** Dieses Forum widmet sich Sicherungskonzepten, Wiederherstellungszielen und Notfallübungen. Besprochen werden Tests und Dokumentation. Ziel ist, im Ernstfall handlungsfähig zu bleiben.

---

## 45. Migration & Hybrid Cloud

**Slug:** `migration-hybrid`

**Kategorie-Beschreibung (1 Satz):** Umzug in die Cloud und Betrieb hybrider Umgebungen.

### 45.1 Migrationsplanung & Bewertung

**Slug:** `migration-hybrid/migrationsplanung`

**Forum-Beschreibung:** Dieses Forum behandelt Bestandsaufnahme, Strategien und Priorisierung. Besprochen werden Risiken und Zeitplanung. Mitglieder teilen Lehren aus abgeschlossenen Projekten.

### 45.2 Hybrid-Konnektivität & Identitäten

**Slug:** `migration-hybrid/hybrid-konnektivitaet`

**Forum-Beschreibung:** Hier geht es um VPN, dedizierte Leitungen und Verzeichnissynchronisierung. Diskutiert werden Ausfallsicherheit und Sicherheit. Praxisberichte helfen bei der Planung.

### 45.3 Mandantenwechsel & Konsolidierung

**Slug:** `migration-hybrid/mandantenwechsel`

**Forum-Beschreibung:** Dieses Forum widmet sich Zusammenführung und Umzug von Mandanten, Domänen und Postfächern. Besprochen werden Reihenfolge, Tests und Rückfallpläne. Ziel ist ein kontrollierter Übergang ohne Datenverlust.

---

## 46. Projektmanagement & Agile Methoden

**Slug:** `projektmanagement-agile`

**Kategorie-Beschreibung (1 Satz):** Planung und Steuerung von Projekten mit modernen Werkzeugen.

### 46.1 Scrum, Kanban & Teamorganisation

**Slug:** `projektmanagement-agile/scrum-kanban`

**Forum-Beschreibung:** Dieses Forum behandelt agile Methoden und deren Umsetzung in Jira und anderen Werkzeugen. Besprochen werden Rituale und Kennzahlen. Mitglieder teilen, was in der Praxis funktioniert.

### 46.2 Microsoft Planner, To Do & Projektwerkzeuge

**Slug:** `projektmanagement-agile/planner-todo-projekte`

**Forum-Beschreibung:** Hier geht es um Aufgabenverwaltung im Microsoft-Umfeld und ergänzende Werkzeuge. Diskutiert werden Vorlagen und Zusammenarbeit im Team. Vergleiche mit anderen Anbietern sind willkommen.

### 46.3 Roadmaps, Reporting & Stakeholder-Kommunikation

**Slug:** `projektmanagement-agile/roadmaps-reporting`

**Forum-Beschreibung:** Dieses Forum widmet sich Planung, Berichten und Abstimmung mit Beteiligten. Besprochen werden verständliche Darstellungen. Ziel ist Transparenz ohne unnötigen Aufwand.

---

## 47. Wissensmanagement & Dokumentation

**Slug:** `wissensmanagement`

**Kategorie-Beschreibung (1 Satz):** Strukturierung, Pflege und Nutzung von Unternehmenswissen.

### 47.1 Informationsarchitektur & Taxonomie

**Slug:** `wissensmanagement/informationsarchitektur`

**Forum-Beschreibung:** Dieses Forum behandelt Strukturen, Begriffe und Metadaten für Wissensbestände. Besprochen werden Ordnungskonzepte über mehrere Werkzeuge hinweg. Mitglieder teilen erprobte Modelle.

### 47.2 Technische Dokumentation & Runbooks

**Slug:** `wissensmanagement/technische-dokumentation`

**Forum-Beschreibung:** Hier geht es um verständliche Anleitungen, Architekturdokumente und Betriebshandbücher. Diskutiert werden Vorlagen und Pflegeprozesse. Ziel ist Dokumentation, die im Alltag genutzt wird.

### 47.3 Wikis, Lernpfade & Onboarding

**Slug:** `wissensmanagement/wikis-onboarding`

**Forum-Beschreibung:** Dieses Forum widmet sich Wikis, Schulungsmaterial und Einarbeitung neuer Teammitglieder. Besprochen werden Aufbau und Aktualität. Praxisbeispiele zeigen, wie Wissen nachhaltig weitergegeben wird.

---

## 48. Google Apps Script, AppSheet & Workspace-Automatisierung

**Slug:** `workspace-automatisierung`

**Kategorie-Beschreibung (1 Satz):** Automatisierung und Low-Code im Google-Umfeld.

### 48.1 Google Apps Script

**Slug:** `workspace-automatisierung/google-apps-script`

**Forum-Beschreibung:** Dieses Forum behandelt Skripte für Tabellen, Dokumente, Formulare und E-Mails. Besprochen werden Auslöser, Berechtigungen und Fehlersuche. Codebeispiele sind willkommen, sofern sie keine Zugangsdaten enthalten.

### 48.2 AppSheet & Low-Code-Anwendungen

**Slug:** `workspace-automatisierung/appsheet-low-code`

**Forum-Beschreibung:** Hier geht es um den Bau von Anwendungen ohne klassische Programmierung. Diskutiert werden Datenquellen, Regeln und Freigabe. Mitglieder teilen Anwendungsfälle aus Fachbereichen.

### 48.3 Looker Studio & Google-Datenberichte

**Slug:** `workspace-automatisierung/looker-studio-berichte`

**Forum-Beschreibung:** Dieses Forum widmet sich Berichten, Datenquellen und Visualisierungen im Google-Umfeld. Besprochen werden Gestaltung und Aktualisierung. Ziel sind verständliche Dashboards für Teams.

---

## 49. Cloud-Zertifizierungen & Karriere

**Slug:** `zertifizierungen-karriere`

**Kategorie-Beschreibung (1 Satz):** Lernwege, Prüfungen und berufliche Entwicklung in der Cloud-Welt.

### 49.1 Zertifizierungen: AWS, Azure & Google Cloud

**Slug:** `zertifizierungen-karriere/zertifizierungen-cloud`

**Forum-Beschreibung:** Dieses Forum behandelt Lernpläne, Prüfungsvorbereitung und Erfahrungen mit Zertifizierungen. Besprochen werden Reihenfolge und Lernmaterial. Bitte keine Prüfungsfragen oder geschützten Inhalte teilen.

### 49.2 Microsoft 365, Power Platform & Security-Zertifizierungen

**Slug:** `zertifizierungen-karriere/zertifizierungen-microsoft`

**Forum-Beschreibung:** Hier geht es um Wege zu Microsoft-Qualifikationen für Administratoren, Entwickler und Analysten. Diskutiert werden Vorbereitung und Nutzen. Erfahrungsberichte helfen bei der Auswahl.

### 49.3 Karrierewege, Bewerbung & Weiterbildung

**Slug:** `zertifizierungen-karriere/karrierewege-weiterbildung`

**Forum-Beschreibung:** Dieses Forum widmet sich Berufsbildern, Gehaltsgesprächen und Weiterbildung in Cloud, Sicherheit und KI. Besprochen werden Lebenslauf und Portfolio. Mitglieder unterstützen sich gegenseitig mit Erfahrungen.

---

## 50. Community-Lounge & Ökosystem-News

**Slug:** `community-lounge`

**Kategorie-Beschreibung (1 Satz):** Vorstellung, Neuigkeiten und Austausch rund um Cloud-, KI- und Produktivitätsthemen.

### 50.1 Willkommen & Vorstellungsrunde

**Slug:** `community-lounge/willkommen-vorstellung`

**Forum-Beschreibung:** Dieses Forum ist der Ort, um sich vorzustellen und die Community kennenzulernen. Neue Mitglieder erzählen, woran sie arbeiten und was sie interessiert. Die Regeln der Community werden hier freundlich erklärt.

### 50.2 Ökosystem-News, Ankündigungen & Roadmaps

**Slug:** `community-lounge/oekosystem-news`

**Forum-Beschreibung:** Hier werden Neuerungen von Cloud-Anbietern und Plattformen gesammelt und eingeordnet. Bitte verlinkt stets die offizielle Quelle und trennt Fakten von Vermutungen. Diskussionen bleiben sachlich und belegt.

### 50.3 Projekte zeigen, Feedback & Zusammenarbeit

**Slug:** `community-lounge/projekte-feedback`

**Forum-Beschreibung:** Dieses Forum bietet Raum für eigene Projekte, Werkzeuge und Ideen. Mitglieder geben konstruktives Feedback und suchen Mitstreiter. Bitte beschreibt Ziel, Stand und gewünschte Unterstützung.

---

## 8. Abschluss-Checkliste vor Freigabe

- [ ] 50 Kategorien mit je 3 Foren vollständig
- [ ] Alle Slugs eindeutig und URL-tauglich
- [ ] Keine Logos, Zugangsdaten oder personenbezogenen Daten enthalten
- [ ] Rechtsthemen als Orientierung gekennzeichnet
- [ ] Sortierung und Benennung durch Michelle-Sandra Affronter II geprüft
- [ ] Test im CommunityOS Forum (Testumgebung, Backup vorhanden)
- [ ] Erst danach Live-Schaltung nach ausdrücklicher Freigabe

*Created with AI by Affronter Cloud AI-Ecosystem · Affronter II | AI-Development and Digital Services*
