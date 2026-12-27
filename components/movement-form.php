<? /* $mov: the Movement or Template to edit, or one with only the defaults (no id) to create it */ ?>
<?$entity = $mov instanceof Template ? 'template' : 'movement' ?>
<form class="dialog-form" method="post" action="/<?= $entity ?>">
    <h4><?= $mov->id ? 'edit' : 'new' ?> <?= $entity ?></h4>
    <?if ($mov->id): ?>
        <input type="hidden" name="id" value="<?= $mov->id ?>"/>
    <?endif ?>
    <label>amount
        <input type="number" name="value" value="<?= $mov->value ?>" min="0.01" step="0.01" inputmode="decimal" required/>
    </label>
    <label>description
        <input type="text" name="description" value="<?= htmlspecialchars($mov->description ?? '') ?>"/>
    </label>
    <?if ($mov instanceof Template): ?>
        <div class="fields">
            <label>day of the month
                <input type="number" name="day" value="<?= $mov->nth_day_month ?? $mov->nth_business_day_month ?>" min="1" max="<?= $mov->nth_business_day_month ? 20 : 31 ?>" inputmode="numeric" required/>
            </label>
            <label>counting
                <select name="day_type" onchange="this.form.elements.day.max = this.value === 'business' ? 20 : 31">
                    <option value="fixed">all days</option>
                    <option value="business" <?= $mov->nth_business_day_month ? 'selected' : '' ?>>mon to fri</option>
                </select>
            </label>
        </div>
        <div class="fields">
            <label>since
                <input type="date" name="from_date" value="<?= $mov->from?->format('Y-m-d') ?>" required/>
            </label>
            <label>until (optional)
                <input type="date" name="until_date" value="<?= $mov->until?->format('Y-m-d') ?>"/>
            </label>
        </div>
    <?else: ?>
        <label>date
            <input type="date" name="date" value="<?= $mov->date->format('Y-m-d') ?>" required/>
        </label>
    <?endif ?>
    <label>strategy
        <select name="strategy">
            <?foreach (Strategy::cases() as $strategy): ?>
                <option value="<?= $strategy->value ?>" <?= $strategy === $mov->strategy ? 'selected' : '' ?>><?= str_replace('-', ' ', $strategy->value) ?></option>
            <?endforeach ?>
        </select>
    </label>
    <?foreach (['source' => $mov->source, 'target' => $mov->target] as $name => $selected): ?>
        <label><?= $name === 'source' ? 'from' : 'to' ?>
            <select name="<?= $name ?>" required>
                <option value="">select an account</option>
                <?foreach ($accounts as $acc): ?>
                    <option value="<?= $acc->id ?>" <?= $acc->id === $selected?->id ? 'selected' : '' ?>><?= htmlspecialchars($acc->description) ?></option>
                <?endforeach ?>
            </select>
        </label>
    <?endforeach ?>
    <?if ($tags): ?>
        <?$selected = array_filter($tags, fn($tag) => in_array($tag->id, $mov->tagIds)) ?>
        <span id="tags-label">tags</span>
        <details class="dropdown tags" onchange="this.querySelector('summary').textContent = [...this.querySelectorAll(':checked')].map(tag => tag.parentElement.textContent.trim()).join(', ') || 'select tags'">
            <summary aria-describedby="tags-label"><?= htmlspecialchars(implode(', ', array_column($selected, 'description')) ?: 'select tags') ?></summary>
            <ul>
                <?foreach ($tags as $tag): ?>
                    <li>
                        <label><input type="checkbox" name="tags[]" value="<?= $tag->id ?>" <?= in_array($tag, $selected) ? 'checked' : '' ?>/> <?= htmlspecialchars($tag->description) ?></label>
                    </li>
                <?endforeach ?>
            </ul>
        </details>
    <?else: ?>
        <p><small>there are no tags yet</small></p>
    <?endif ?>
    <div class="actions">
        <button type="button" class="outline secondary" onclick="this.closest('dialog').close()">cancel</button>
        <input type="submit" value="save" aria-keyshortcuts="Control+Enter"/>
        <?if ($mov->id): ?>
            <? /* After save, because Enter uses the first submit button. The CSS puts it on the left */ ?>
            <button type="submit" class="outline delete" formaction="/<?= $entity ?>/delete" formnovalidate onclick="return confirm('Delete this <?= $entity ?>?')">delete</button>
        <?endif ?>
    </div>
</form>
