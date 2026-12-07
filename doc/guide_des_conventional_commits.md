# Les Conventional Commits (Commits Conventionnels)

Ces préfixes font partie d'une norme largement adoptée appelée **Conventional Commits**. Ils permettent de structurer l'historique Git, de le rendre facile à lire d'un seul coup d'œil, de générer automatiquement des journaux de modifications (*changelogs*) et de déterminer les montées de version (majeure, mineure, correctif) pour le versionnage sémantique (*Semantic Versioning*).

Bien que la spécification officielle ne rende obligatoires que deux types principaux (`feat` et `fix`), plusieurs autres issues de la convention Angular sont devenues des standards de fait.

## Liste complète des types standards

| Type | Description | Exemple |
| :--- | :--- | :--- |
| **`feat`** | Une **nouvelle fonctionnalité** pour l'utilisateur | `feat(auth): add Google OAuth login` |
| **`fix`** | Une **correction de bug** pour l'utilisateur | `fix(cart): resolve null pointer on checkout` |
| **`docs`** | Modifications concernant uniquement la **documentation** | `docs(readme): update API installation steps` |
| **`style`** | Changements de **style de code** (formatage, points-virgules manquants, espaces) n'affectant pas la logique | `style(header): format CSS indentation` |
| **`refactor`** | Modification du code qui ne corrige ni un bug ni n'ajoute de fonctionnalité (amélioration de la structure ou de la lisibilité) | `refactor(parser): simplify token matching loop` |
| **`perf`** | Modification du code visant spécifiquement à améliorer les **performances** | `perf(query): add index to user email column` |
| **`test`** | Ajout de nouveaux **tests** ou correction de tests existants | `test(auth): add unit tests for password hashing` |
| **`build`** | Changements affectant le système de **build** ou les dépendances externes | `build(deps): upgrade Spring Boot to version 3.3` |
| **`ci`** | Changements dans les fichiers de configuration et scripts d'**intégration continue (CI)** | `ci(actions): add automated lint step to workflow` |
| **`chore`** | Autres tâches diverses de maintenance qui ne modifient ni le code source ni les tests | `chore(gitignore): ignore local IDE workspace files` |
| **`revert`** | **Annule** un commit précédent | `revert: feat(auth): roll back Google OAuth` |

---

## Anatomie d'un Conventional Commit

Un message de commit respectant cette convention suit généralement la structure suivante :

```text
type(scope): description courte
```

* **`type`** : L'un des mots-clés ci-dessus (`feat`, `fix`, etc.).
* **`scope` (optionnel)** : Le module, le composant ou le fichier spécifique affecté, placé entre parenthèses (ex. : `feat(database): ...`).
* **`!` (optionnel pour les changements majeurs / *Breaking Changes*)** : L'ajout d'un point d'exclamation juste avant les deux-points indique une rupture de compatibilité dans l'API (ex. : `feat(api)!: drop support for v1 endpoints`).
* **Description** : Un résumé court et à l'impératif du changement effectué (ex. : « add », et non « added » ou « adds »).