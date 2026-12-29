/**
 * @ Author: Ibra Le Jorgo
 * @ Email: ibralejorgo@gmail.com
 * @ Create Time: Mardi 29 Décembre 2026 21:02
 * @ Description: Crée ou met à jour l'inventaire du README de chaque dossier, à partir de l'en-tête de ses fichiers. Avec --verifie, signale les README en retard sans rien écrire.
 */

import { execFileSync } from 'node:child_process'
import { existsSync, readFileSync, writeFileSync } from 'node:fs'
import { basename, dirname, extname, join } from 'node:path'

const DEBUT = '<!-- inventaire : écrit par scripts/readmes.mjs -->'
const FIN = '<!-- fin inventaire -->'

// Dossiers décrits à la main, ou dont le contenu est généré
const IGNORES = /^(docs|maquettes|\.githooks)(\/|$)|(^|\/)(storage|generated|cache|public)(\/|$)/

// Rôle écrit dans un nouveau README selon le nom du dossier
const ROLES = {
  Commands: 'Ce que l’on peut demander de **changer** : une classe par action, sans logique.',
  Queries: 'Ce que l’on peut demander de **lire** : une classe par question, sans logique.',
  Handlers: 'La logique : une classe par commande ou par lecture.',
  Controllers: 'Reçoivent l’appel, passent la commande ou la lecture au bus, rendent la réponse.',
  Requests: 'Vérifient ce qui est envoyé à l’API avant toute action.',
  Resources: 'Forme des réponses de l’API : seuls les champs prévus sortent.',
  Models: 'Tables de la base vues depuis le code.',
  Enums: 'Listes de valeurs fermées : états, types.',
  Events: 'Ce qui vient de se passer, annoncé aux autres modules.',
  Listeners: 'Réactions aux événements.',
  Jobs: 'Tâches faites en arrière-plan.',
  Mail: 'Emails envoyés.',
  Providers: 'Branchement du module : routes et associations commande → logique.',
  Migrations: 'Création et évolution des tables.',
  Services: 'Calculs et règles réutilisés par plusieurs classes du module.',
  Rules: 'Règles de validation réutilisables.',
  DTOs: 'Objets de données passés d’une couche à l’autre.',
  Middleware: 'Contrôles faits avant chaque appel.',
  Console: 'Commandes lancées à la main ou à heure fixe.',
}

/** Lit un champ de l'en-tête (« @ Description: … ») dans les premières lignes d'un fichier. */
function champ(texte, nom) {
  return texte.slice(0, 1500).match(new RegExp(`@ ${nom}: (.+)`))?.[1]?.trim()
}

/** « Mardi 29 Décembre 2026 14:05 » devient « 29 Décembre 2026 ». */
function jour(date) {
  return date?.split(' ').slice(1, 4).join(' ') ?? ''
}

/** Écrit le tableau d'un dossier : une ligne par fichier qui porte un en-tête. */
function inventaire(dossier, fichiers) {
  const lignes = fichiers.filter((f) => extname(f) !== '.md').sort().map((f) => {
    const texte = readFileSync(join(dossier, f), 'utf8')
    const role = champ(texte, 'Description')
    return role ? `| \`${f}\` | ${role.replaceAll('|', '\\|')} | ${champ(texte, 'Author')} | ${jour(champ(texte, 'Create Time'))} |` : null
  }).filter(Boolean)
  return lignes.length ? ['| Fichier | Rôle | Auteur | Date |', '|---|---|---|---|', ...lignes].join('\n') : 'Aucun fichier signé ici : voir les sous-dossiers.'
}

// Fichiers suivis par git ou nouveaux, sans les fichiers ignorés
const suivis = execFileSync('git', ['ls-files', '-co', '--exclude-standard'], { encoding: 'utf8' }).split('\n').filter((f) => f && existsSync(f))
const parDossier = new Map()
for (const f of suivis) {
  // Un dossier qui ne contient que des sous-dossiers a droit à son README aussi
  for (let d = dirname(f), direct = true; d !== '.'; d = dirname(d), direct = false) {
    if (!parDossier.has(d)) parDossier.set(d, [])
    if (direct) parDossier.get(d).push(basename(f))
  }
}

const verifie = process.argv.includes('--verifie')
const problemes = []
for (const [dossier, fichiers] of parDossier) {
  if (IGNORES.test(dossier)) continue
  const chemin = join(dossier, 'README.md')
  const nouveau = !existsSync(chemin)
  const table = `${DEBUT}\n${inventaire(dossier, fichiers)}\n${FIN}`
  let texte
  if (nouveau) {
    const role = ROLES[basename(dossier)] ?? 'RÔLE À ÉCRIRE'
    const date = new Date().toISOString().slice(0, 10)
    texte = `# ${basename(dossier)}\n\n${role}\n\n${table}\n\n## Historique\n- ${date} : création.\n`
  } else {
    const avant = readFileSync(chemin, 'utf8')
    const debut = avant.indexOf(DEBUT)
    texte = debut < 0 ? avant : avant.slice(0, debut) + table + avant.slice(avant.indexOf(FIN) + FIN.length)
    if (texte === avant && !avant.includes('RÔLE À ÉCRIRE')) continue
  }
  if (!verifie) writeFileSync(chemin, texte)
  if (verifie || texte.includes('RÔLE À ÉCRIRE')) problemes.push(chemin)
}

if (problemes.length) {
  console.error(`${verifie ? 'README en retard, lancer « npm run readmes »' : 'Rôle à écrire'} :\n${problemes.join('\n')}`)
  process.exitCode = 1
}
