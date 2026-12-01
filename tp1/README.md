# TP 1 — Le modèle client-serveur

**Étudiante :** Mariem El Houda NIASS — L2-SRTB — **Enseignant :** Dr Keba GUEYE

> **NB :** travail réalisé **seule** (pas de binôme).
> Le compte rendu complet, avec toutes les captures d'écran, est envoyé à l'enseignant au format PDF.

---

## Environnement de travail

| Machine | Adresse | Rôle |
|---|---|---|
| Hôte Windows | 192.168.56.1 | Client 1 : navigateur Edge, client MariaDB en ligne de commande (`mysql.exe` de XAMPP) |
| VM1 (Ubuntu Server 26.04) | 192.168.56.11 | Serveur : MariaDB (port 3306) et Apache (port 80) |
| VM2 (Ubuntu Server 26.04) | 192.168.56.12 | Client 2 : client `mariadb` et `curl` |

- Chaque VM a deux cartes : **NAT** (`enp0s3`, accès Internet pour `apt`) et **réseau privé hôte** (`enp0s8`, réseau du TP 192.168.56.0/24).
- VM2 a été créée par **clonage** de VM1 (nouvelles adresses MAC, nouveau nom, nouvel identifiant machine, adresse .12).
- **Client Windows :** l'énoncé propose HeidiSQL ou le client en ligne de commande. J'ai utilisé le client en ligne de commande fourni avec **XAMPP** (`C:\xampp\mysql\bin\mysql.exe`), déjà installé sur mon ordinateur. Seul le client de XAMPP est utilisé : le seul serveur du TP est VM1.

---

## Partie 1 — Préparer le serveur (VM1)

```bash
sudo apt install -y mariadb-server
sudo mariadb < tp1/scolarite.sql
sudo mariadb
```

### Q1. Nombre d'étudiants, d'EC et de notes. Schéma des tables.

La base contient **30 étudiants**, **6 EC** et **180 notes** (30 × 6).

| Table | Clé primaire (PK) | Clé(s) étrangère(s) (FK) |
|---|---|---|
| filiere | code | — |
| etudiant | matricule | filiere → filiere(code) |
| ec | code | — |
| note | id | matricule → etudiant(matricule) ; ec → ec(code) |

```
filiere (code PK, libelle)
    1 ──── n
etudiant (matricule PK, prenom, nom, filiere FK, email)
    1 ──── n
note (id PK, matricule FK, ec FK, valeur)
    n ──── 1
ec (code PK, intitule, credits)
```

Une note relie un étudiant et un EC. Le couple (matricule, ec) est unique : un étudiant a une seule note par EC.

### Q2. Le client `mariadb` et le serveur `mariadbd` sont-ils le même programme ?

Non. Avec `ps -ef | grep -i mariadb` (pendant qu'une session `sudo mariadb` est ouverte) :

- le **serveur** `/usr/sbin/mariadbd` (PID 2220) tourne sous le compte `mysql`, a été lancé par systemd (PPID 1) et n'a pas de terminal (`?`) ;
- le **client** `mariadb` (PID 2963) a été lancé par l'utilisateur depuis un terminal (`pts/1`).

Ce sont deux programmes distincts qui communiquent entre eux, même sur la même machine.

---

## Partie 2 — Ouvrir le service au réseau

```bash
sudo ss -tlnp | grep 3306          # 127.0.0.1:3306 au départ
sudo sed -i 's/^bind-address.*/bind-address = 0.0.0.0/' /etc/mysql/mariadb.conf.d/50-server.cnf
sudo systemctl restart mariadb
sudo ss -tlnp | grep 3306          # 0.0.0.0:3306 après
sudo mariadb < tp1/utilisateurs_tp1.sql
sudo ufw status                    # inactive : rien à ouvrir
```

### Q3. Que signifie l'erreur 10061 ?

C'est le code Windows de **« connexion refusée »**. VM1 était **joignable** (elle a répondu par un refus, et le ping fonctionnait). Le serveur MariaDB **fonctionnait**, mais il n'écoutait que sur 127.0.0.1 : le système de VM1 a donc refusé la connexion sur 192.168.56.11:3306. Une machine injoignable aurait donné un délai dépassé (10060).

### Q4. Écouter sur 127.0.0.1 ou sur 0.0.0.0 ?

- **127.0.0.1** (bouclage) : seuls les programmes de **la même machine** peuvent se connecter.
- **0.0.0.0** : le serveur écoute sur **toutes les interfaces**, donc aussi depuis le réseau.

Ubuntu choisit 127.0.0.1 par défaut **pour la sécurité** : la base de données n'est pas exposée au réseau tant que l'administrateur ne l'a pas décidé.

### Q5. `SELECT USER(), CURRENT_USER();`

| Fonction | Résultat | Signification |
|---|---|---|
| `USER()` | `etudiant@192.168.56.1` | identité réelle du client : nom donné et adresse d'où il vient |
| `CURRENT_USER()` | `etudiant@192.168.56.%` | compte du serveur utilisé pour l'authentifier et appliquer ses droits |

La connexion venant de 192.168.56.1 correspond au motif `192.168.56.%` : ce sont les droits de ce compte (SELECT seulement) qui s'appliquent.

### Q6. Se connecter en root depuis le réseau ?

**Avec aucun compte** : `ERROR 1045 Access denied for user 'root'@'192.168.56.1'`. Le seul compte root est `'root'@'localhost'`. C'est une bonne chose : root a tous les droits ; s'il était accessible depuis le réseau, un attaquant pourrait essayer de deviner son mot de passe. C'est le **principe du moindre privilège**.

---

## Partie 3 — Plusieurs clients, un seul serveur

```bash
SELECT SLEEP(20);   # en même temps sur Windows (etudiant) et VM2 (secretariat)
sudo mariadb -e "SELECT ID, USER, HOST, DB, COMMAND, TIME, INFO FROM information_schema.PROCESSLIST"
sudo ss -tn state established '( sport = :3306 )'
```

### Q7. Adresse IP et port source de chaque client

| Client | Compte | IP : port source | Serveur |
|---|---|---|---|
| Windows | etudiant | 192.168.56.1 : 57700 | 192.168.56.11 : 3306 |
| VM2 | secretariat | 192.168.56.12 : 51856 | 192.168.56.11 : 3306 |

Ces ports ont été choisis **automatiquement par le système d'exploitation de chaque client** : ce sont des **ports éphémères**. 3306 est le port d'écoute **connu** du serveur ; le client prend simplement un port libre. Une connexion TCP est identifiée par (IP client, port client, IP serveur, port serveur) : le serveur distingue ainsi les deux clients.

### Q8. Messages d'erreur, emplacement et vérification des droits

- `etudiant` : **ERROR 1142 — UPDATE command denied** (il n'a que SELECT).
- `secretariat` : UPDATE réussi (1 row affected), mais **ERROR 1142 — DELETE command denied**.

Les droits sont enregistrés **sur le serveur**, dans la base système `mysql` (créés par les `GRANT` de `utilisateurs_tp1.sql`), et c'est **le serveur** qui les vérifie à chaque requête. La sécurité ne doit jamais reposer sur le client : elle doit être appliquée côté serveur.

### Q9. Windows voit-il la note modifiée par VM2 ?

**Oui**, immédiatement : **12.00** au lieu de 9.25. Les données existent **en un seul exemplaire sur le serveur** et chaque client les redemande à chaque requête. Cette **centralisation** garantit la **cohérence** des données.

---

## Partie 4 — Le serveur web

```bash
sudo apt install -y apache2
sudo cp tp1/index.html /var/www/html/index.html
curl -v http://192.168.56.11/              # sur VM2
sudo tail -5 /var/log/apache2/access.log   # sur VM1
sudo ss -tlnp | grep -E ':80|:3306'
```

### Q10. Requête et réponse dans `curl -v`

- **Requête** (lignes `>`) : `GET / HTTP/1.1` (méthode, chemin, version), puis les en-têtes `Host`, `User-Agent: curl/8.18.0`, `Accept: */*`.
- **Réponse** (lignes `<`) : `HTTP/1.1 200 OK` (version, code d'état, libellé), puis les en-têtes `Date`, `Server: Apache/2.4.66 (Ubuntu)`, `Last-Modified`, `Content-Length: 1145`, `Content-Type: text/html` ; après une ligne vide, le corps (code HTML).

### Q11. Informations de `access.log`

Pour chaque requête : **adresse IP du client**, **date et heure**, **ligne de requête**, **code de réponse**, **taille**, page d'origine (Referer) et **logiciel client** (User-Agent).

| Client | Requête et code | User-Agent |
|---|---|---|
| Windows (192.168.56.1) | `GET /` → 200 ; `GET /favicon.ico` → 404 | Edge (Windows NT 10.0) |
| VM2 (192.168.56.12) | `GET /` → 200 | curl/8.18.0 |

### Q12. Comment le système choisit le programme ? Pourquoi adresse ET port ?

Grâce au **port de destination** de l'en-tête TCP : 3306 → `mariadbd`, 80 → `apache2`. L'**adresse IP** désigne la **machine**, le **port** désigne le **programme**. Comme c'est le client qui prend l'initiative, il doit connaître les deux à l'avance.

### Q13. Connexion persistante ou requête-réponse ?

| | MariaDB (persistante) | HTTP (requête-réponse) |
|---|---|---|
| Avantage | rapide : une seule authentification, le serveur garde le contexte | léger : le serveur ne garde rien, il peut servir beaucoup de clients |
| Inconvénient | chaque client occupe des ressources même inactif | le serveur ne se souvient pas du client (protocole sans état) |

Un site web « se souvient » d'un utilisateur grâce aux **cookies de session** : le serveur envoie un identifiant (`Set-Cookie`) que le navigateur renvoie à chaque requête (`Cookie`).

---

## Partie 5 — Les limites du modèle

### Q14. Le serveur s'arrête (`sudo systemctl stop mariadb`)

- Windows (déjà connecté) : **ERROR 2013 — Lost connection to MySQL server during query**.
- VM2 (nouvelle connexion) : **ERROR 2002 — Can't connect to server on '192.168.56.11'**.

**Tous les clients** sont affectés. C'est le **point unique de défaillance** (SPOF, *Single Point Of Failure*).

### Q15. Ce qui circule sur le réseau

```bash
sudo tcpdump -i enp0s8 -A -s0 'tcp port 3306'
```

On lit **en clair** : le nom du compte (`etudiant`), la base (`scolarite`), la requête complète (`SELECT nom, valeur FROM note …`) et les données de la réponse (SECK, 9.50, 16.50, 15.50…).

Le **mot de passe n'apparaît pas en clair** : la méthode `mysql_native_password` envoie seulement une empreinte calculée à partir du mot de passe et d'un nombre aléatoire envoyé par le serveur.

**Solution :** chiffrer les échanges avec **TLS/SSL** (certificat sur le serveur, `REQUIRE SSL` pour les comptes), ou passer par un tunnel SSH ou un VPN. Pour le web : **HTTPS**.

---

## Synthèse

| Caractéristique | MariaDB | Apache (HTTP) |
|---|---|---|
| Machine et port du serveur | VM1 (192.168.56.11), port 3306 | VM1 (192.168.56.11), port 80 |
| Logiciel client utilisé | `mysql.exe` (XAMPP) sur Windows, `mariadb` sur VM2 | Edge sur Windows, `curl` sur VM2 |
| Qui prend l'initiative de la connexion ? | Le client | Le client |
| Durée de vie d'une connexion | Toute la session (persistante) | Une requête et sa réponse |
| Où sont vérifiés les droits ? | Sur le serveur (comptes et GRANT) | Sur le serveur (configuration d'Apache) |
| Effet d'un arrêt du serveur | Tous les clients bloqués (2013 / 2002) | Plus aucune page pour aucun client |

### Q16. Le modèle client-serveur

Le modèle client-serveur est une organisation dans laquelle un programme, le **serveur**, fonctionne en permanence sur une machine connue et **attend** des demandes sur un port connu (3306 pour MariaDB, 80 pour Apache). Les **clients** (Windows, VM2) **prennent l'initiative** : ils se connectent à l'adresse et au port du serveur, envoient une requête et attendent la réponse. Le serveur **détient les données** et **décide des droits** de chaque compte. Les clients ne communiquent jamais entre eux. Un serveur peut servir plusieurs clients en même temps, et une machine peut faire tourner plusieurs serveurs, chacun sur son port.

- **Avantages :** cohérence des données (un seul exemplaire sur le serveur) ; sécurité centralisée (droits vérifiés au serveur).
- **Inconvénients :** point unique de défaillance ; trafic en clair sans chiffrement (et risque de surcharge du serveur).

---

## Difficultés rencontrées et solutions

| Difficulté | Solution |
|---|---|
| Pas de VM (séances d'installation manquées) | Installation d'Ubuntu Server sur VM1, VM2 par clonage, installation de MariaDB |
| Carte Host-Only en 169.254.x.x | Configurée manuellement en 192.168.56.1 / 255.255.255.0 |
| Clavier QWERTY / installateur AZERTY | Chiffres et symboles tapés avec la touche Maj |
| Erreur netplan après clonage (ancienne adresse MAC) | Suppression des lignes `match`, `macaddress`, `set-name`, puis `netplan apply` |
| Pas de copier-coller dans la console des VM | Connexion aux VM en SSH depuis le Terminal Windows |
| Client MariaDB sous Windows | Client en ligne de commande de XAMPP au lieu de HeidiSQL |

**Versions :** Ubuntu 26.04, MariaDB 11.8.6, Apache 2.4.66, curl 8.18.0 (plus récentes que celles de l'énoncé, sans impact sur le TP).
