<div class="flex flex-col gap-6">
    <div class="flex justify-between items-center">
        <h3 class="text-xl font-bold m-0"><?= __('admin.modules.contact.title') ?></h3>
        <button class="btn btn-primary btn-sm"><?= __('admin.common.save') ?></button>
    </div>

    <div class="card">
        <div class="card-body grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="label"><?= __('admin.modules.contact.email') ?></label>
                <input type="email" class="input" value="<?= htmlspecialchars($contact['email']) ?>">
            </div>
            <div>
                <label class="label"><?= __('admin.modules.contact.phone') ?></label>
                <input type="text" class="input" value="<?= htmlspecialchars($contact['phone']) ?>">
            </div>
            <div class="md:grid-cols-2">
                <label class="label"><?= __('admin.modules.contact.address') ?></label>
                <input type="text" class="input" value="<?= htmlspecialchars($contact['address']) ?>">
            </div>
            <div>
                <label class="label"><?= __('admin.modules.contact.hours') ?></label>
                <input type="text" class="input" value="<?= htmlspecialchars($contact['hours']) ?>">
            </div>
        </div>
    </div>
</div>
