<nav class="sidebar" id="adminSidebar" aria-label="Admin workspace">
        <p class="sidebar-heading">WORKSPACE</p>
        <ul class="sidebar-menu list-unstyled">
            <?php foreach (['dashboard'=>'Dashboard','orders'=>'Laundry Orders','customers'=>'Customers','services'=>'Services & Pricing','machines'=>'Washing Machines','reports'=>'Reports & Sales','settings'=>'Settings'] as $key=>$label): ?>
                <li><a class="<?= $section === $key ? 'active' : '' ?>" href="<?= admin_url($key) ?>" <?= $section === $key ? 'aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><?= ['dashboard'=>'▦','orders'=>'▤','customers'=>'♙','services'=>'◈','machines'=>'◉','reports'=>'▥','settings'=>'⚙'][$key] ?></span><span><?= admin_e($label) ?></span></a></li>
            <?php endforeach ?>
        </ul>
        <div class="sidebar-note"><span class="note-drop" aria-hidden="true">◒</span><span>Keep things<br><strong>clean &amp; fresh.</strong></span></div>
    </nav>
