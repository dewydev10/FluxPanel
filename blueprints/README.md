# FluxPanel Blueprintek

Minden blueprint egy mappa `blueprint.json` fájllal.

## blueprint.json mezők

| Mező | Kötelező | Leírás |
|------|----------|--------|
| name | Igen | Megjelenő név |
| uuid | Nem | Egyedi azonosító (auto ha hiányzik) |
| startup | Igen | Indító parancs, `{{VAR}}` helyettesítéssel |
| variables | Nem | Környezeti változók listája |
| install_script | Nem | Első telepítéskor futó parancs |

## Változó objektum

```json
{"name": "TOKEN", "env": "TOKEN", "label": "API Token", "default": ""}
```

Import: Admin → Blueprintek → Importálás
