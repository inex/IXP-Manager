---
paths:
  - 'app/Console/Commands/**'
---

# Commands

## Command base class and signatures

- Group commands by functional area (e.g. `Grapher`, `RipeAtlas`, `User`): put the class in `app/Console/Commands/<Area>/` and use the signature `<area>:<kebab-case-action>`, e.g. `Grapher/UploadStatsToDb.php` → `grapher:upload-stats-to-db`. For a new area, the prefix is the kebab-case folder name.
- Extend `IXP\Console\Commands\Command`. If the area already has a shared base class (e.g. `Grapher\GrapherCommand`, `MailingList\MailingList`), extend that instead. Don't create a new base class unless several commands share logic.
- Existing signatures are an external contract that operators script against. Never rename one, even where it doesn't match its folder (e.g. `Switches/` → `switch:`, `Upgrade/` → `update:`, root-level `ixp-manager:` commands).
