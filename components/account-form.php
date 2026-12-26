<? /* $acc: the Account to edit, or null to create a new one */ ?>
<form class="dialog-form" method="post" action="/account">
    <h4><?= $acc ? 'edit account' : 'new account' ?></h4>
    <?if ($acc): ?>
        <input type="hidden" name="id" value="<?= $acc->id ?>"/>
    <?endif ?>
    <input type="text" name="description" placeholder="desc." value="<?= htmlspecialchars($acc?->description ?? '') ?>" required pattern=".*\S.*" title="The account needs a name"/>
    <div class="actions">
        <button type="button" class="outline secondary" onclick="this.closest('dialog').close()">cancel</button>
        <input type="submit" value="save"/>
    </div>
</form>
