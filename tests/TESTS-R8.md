# Tests manuels de la règle R8 — Annulation

La base de démonstration doit être réinitialisée avant chaque cas, car une réservation ne peut être annulée qu'une fois.

Dans le terminal, à la racine du projet :

```bash
php bin/init-db.php
```

| Test | Réservation | Date du jour | Résultat attendu |
|---|---:|---|---:|
| N2-10 | 1 | 2026-03-02 | Accepté — remboursement 648 000 Ar (100 %) |
| N2-11 | 6 | 2026-03-02 | Accepté — remboursement 120 000 Ar (100 %) |
| N2-12 | 7 | 2026-03-02 | Accepté — remboursement 30 000 Ar (50 %) |
| N2-13 | 8 | 2026-03-02 | Accepté — remboursement 27 000 Ar (50 %) |
| N2-14 | 2 | 2026-03-06 | Accepté — remboursement 202 500 Ar (50 %) |
| N2-15 | 3 | 2026-03-02 | Accepté — remboursement 0 Ar (0 %) |
| N2-16 | 9 | 2026-03-02 | Accepté — remboursement 0 Ar (0 %) |
| N2-17 | 5 | 2026-03-02 | Refusé — réservation déjà commencée (R8) |
| N2-18 | 4 | 2026-03-02 | Refusé — réservation déjà annulée (R8) |
| N2-19 | 99 | 2026-03-02 | Refusé — réservation inconnue (R8) |

Pour chaque cas, cliquer sur « Annuler » sur la ligne concernée et saisir la date du jour indiquée. Pour N2-14, modifier la date du jour dans le formulaire d'annulation en `2026-03-06`.

**Attention :** `php bin/init-db.php` supprime et recrée la base locale `data/cantine.db`. Les données locales ajoutées seront perdues.
