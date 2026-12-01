<dialog class="fediverse-share-dialog" data-fediverse-share-dialog aria-labelledby="fediverse-share-title" aria-describedby="fediverse-share-help">
    <form class="form-stack" data-fediverse-share-form>
        <div class="fediverse-share-dialog-heading">
            <h2 id="fediverse-share-title" data-fediverse-title>Im Fediverse teilen</h2>
            <button class="fediverse-share-close" type="button" data-fediverse-cancel aria-label="Dialog schließen">×</button>
        </div>
        <p id="fediverse-share-help" data-fediverse-help>Gib deinen vollständigen Accountnamen oder deinen Profil-Link ein.</p>
        <label><span data-fediverse-label>Account oder Profil</span><input type="text" inputmode="text" autocomplete="off" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="@name@server.de oder Profil-Link" required data-fediverse-instance></label>
        <p class="field-error" role="alert" data-fediverse-error></p>
        <div class="button-row">
            <button class="button secondary" type="button" data-fediverse-cancel>Abbrechen</button>
            <button class="button primary" type="submit" data-fediverse-submit>Weiter</button>
        </div>
    </form>
</dialog>
