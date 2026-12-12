<?php
$siteNavPrefix = isset($siteNavPrefix) ? $siteNavPrefix : '';
?>
<nav class="uas-nav" aria-label="Navigasi UAS Archive">
    <a class="uas-nav__brand" href="<?= $siteNavPrefix ?>index.html#beranda">
        <span class="uas-nav__mark" aria-hidden="true">RV</span>
        <span>UAS Archive</span>
    </a>
    <div class="uas-nav__links">
        <a class="uas-nav__home" href="<?= $siteNavPrefix ?>index.html#beranda">Beranda</a>
        <a href="<?= $siteNavPrefix ?>index.html#tools">Tools</a>
        <a href="<?= $siteNavPrefix ?>index.html#games">Games</a>
    </div>
</nav>
