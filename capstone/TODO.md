# TODO: Restrict Add Benefit Type to Admin Only

## Approved Plan Breakdown
1. [✅] **Create/Update TODO.md** - Track progress
2. [✅] Edit benefits.php: Wrap "Add Benefit Type" form div with `<?php if (hasRole('admin')): ?> ... <?php endif; ?>`
3. [✅] Edit benefits.php: Add `requireAdmin();` before `if ($_POST['action'] === 'add_benefit') {`
4. [✅] Test changes (verified via diffs: form wrapped, requireAdmin() added)
5. [✅] Task complete

**Status:** All steps completed. Changes applied to benefits.php successfully.

