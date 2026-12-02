# tlloancy Review QR — Mode d’emploi

*Version 1.0.1*

tlloancy Review QR place un court message et un QR code sur une page. Les visiteurs scannent le code et arrivent sur l’URL d’avis (ou de retour) que vous avez choisie. La destination peut être Google, une autre plateforme, ou n’importe quelle page.

Le plugin **n’affiche pas** les avis Google déjà publiés. Pour un carrousel d’avis, utilisez un plugin d’affichage du type Rich Showcase for Google Reviews. Ici, on *oriente* seulement vers un lien « laisser un avis ».

## Démarrage

1. Activez **tlloancy Review QR**.
2. Ouvrez **Réglages → tlloancy Review QR**. La recherche est en haut. Pas de clé API.
3. Saisissez un nom d’établissement ou collez une URL d’avis, puis cliquez un résultat. Cela **enregistre un QR** dans la liste (une petite carte avec son code court).
4. Sur la carte, **Télécharger PNG** pour imprimer (comptoir, table, vitrine, environ 1024 px). **Télécharger SVG** si l’imprimeur veut un fichier vectoriel.
5. Copiez `[tlloancy_review_qr id="…"]` dans une page, un widget ou un constructeur si vous le voulez aussi sur le site. **Supprimer** sur la carte enlève ce QR enregistré.
6. **Enregistrer les modifications** en bas ne stocke que le titre par défaut, la taille et l’option nouvel onglet. Ça n’ajoute ni n’efface de QR.
7. Ou éditez une page et insérez le bloc **tlloancy Review QR**. Même recherche en haut du bloc ; ce QR vit dans la page, pas dans la liste des réglages.
8. Cliquez le titre pour le modifier. Texte anglais par défaut : *Let us know what you think of us !* (traduit en français si le site est en `fr_FR`).

Sur le site, les visiteurs voient le titre, le QR, et éventuellement le nom du lieu.

## Comment marche la recherche

Pas de clé API Google. Un lien d’avis n’en a pas besoin.

* **Place ID** (`ChIJ…`) ou URL Maps qui en contient un → URL officielle « écrire un avis ».
* **Nom d’établissement** → Photon et Nominatim (OpenStreetMap) listent les lieux ; le QR ouvre ce lieu sur Google Maps.
* **N’importe quelle URL https** → le QR encode cette URL telle quelle.

`https://search.google.com/local/writereview?placeid=VOTRE_PLACE_ID`

## N’importe quelle autre destination

Le QR n’est qu’un lien. Exemples qui fonctionnent tels quels :

- avis d’une page Facebook
- Trustpilot, TripAdvisor, Yelp
- un formulaire sur votre site (`https://votresite.com/avis/`)
- une page de réservation ou de NPS

Collez l’URL dans le champ de recherche du bloc ou dans **URL d’avis** de la colonne latérale. Un lien court Google n’est suivi que pour maps.app.goo.gl et goo.gl.

## Code court

Les cartes enregistrées dans les réglages utilisent un identifiant. Le code court charge la même feuille de style que le bloc :

```
[tlloancy_review_qr id="ab12cd34"]
```

Vous pouvez aussi écrire une URL vous-même (widget classique, HTML de constructeur, ou tout champ shortcode) :

```
[tlloancy_review_qr url="https://exemple.com/avis"]
```

Attributs optionnels :

| Attribut | Rôle |
| --- | --- |
| `id` | QR enregistré dans **Réglages → tlloancy Review QR** |
| `heading` | Texte au-dessus du QR |
| `place_id` | Place ID Google (construit l’URL d’avis) |
| `name` | Légende sous le QR |
| `size` | Largeur en pixels (80–640) |
| `align` | `left`, `center`, `right` ou `wide` |

Si vous supprimez une carte, les codes courts qui n’utilisent que cet `id` n’affichent plus de QR.

## Alignement et thème

Le bloc reprend la police et la couleur de texte du thème. Utilisez l’alignement de la barre d’outils du bloc (gauche, centre, droite, large). Le QR reste noir sur blanc pour rester lisible par un appareil photo. Dans une colonne étroite, il se réduit avec le contenant.

## Traductions

La langue source est l’anglais. Une traduction française est fournie dans `languages/`. Vous pouvez ajouter d’autres locales avec le text domain `tlloancy-review-qr`.

## Confidentialité

La page publique n’appelle ni Google ni OpenStreetMap. Les requêtes de recherche (le texte saisi seulement) quittent le site lorsqu’un rédacteur utilise la recherche de fiches. Les QR enregistrés sont stockés dans la base WordPress (`srqr_saved`).
