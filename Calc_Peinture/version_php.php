<?php
// mixcalc.php
// Simple paint mixing calculator (mass -> volume -> mix ratios)
// Save as mixcalc.php and open on a PHP-capable server.
//
// Notes:
// - По умолчанию используются рекомендованные плотности (g/mL).
//   Они подставлены как начальные значения, но можно поменять под ТД.
// - Для "процента растворителя" я реализовал его как процент от объёма базового компонента.
//   Т.е. если у тебя 200 g краски => V_base мл, и выбран 50% растворителя,
//   то V_solvent = V_base * 0.50 (как ты описал в диалоге).
// - Для соотношений "X : Y" (по объёму) отвердителя вычисляется так:
//   V_hardener = V_base * (Y / X).
// - Если хочешь другое поведение (процент от финальной смеси), можно поменять формулу.

function safe_get($key, $default = null) {
    return isset($_REQUEST[$key]) ? $_REQUEST[$key] : $default;
}

// materials definitions (display name, ratio base:hardener, solvent range suggestion)
$materials = [
    'paint'   => [
        'label' => 'Peinture (général)',
        'ratio' => null,      // no fixed hardener ratio
        'solvent_range' => [50, 70], // suggested solvent % (of base volume)
    ],
    'varnish' => [
        'label' => 'Vernis (clearcoat)',
        'ratio' => [4,1],     // 4 : 1 (base : hardener)
        'solvent_range' => [5, 10],
    ],
    'primer'  => [
        'label' => 'Apprêt (primer)',
        'ratio' => [5,1],     // 5 : 1
        'solvent_range' => [15, 30],
    ],
    'wheel'   => [
        'label' => 'Laque roues (wheel lacquer)',
        'ratio' => [2,1],     // 2 : 1
        'solvent_range' => [0, 0], // no solvent by default
    ],
];

// default densities (g/mL) — editable by user; подставлены примерные значения,
// но именно техдок должен определять точные числа.
$defaults = [
    'density_base' => 1.20,   // базовый компонент (пример)
    'density_hardener' => 1.00, // отвердитель (пример)
    'density_solvent' => 0.90,  // растворитель / разбавитель (пример)
];

// Read inputs (if any)
$selected_material = safe_get('material', 'paint');
$weight_g = floatval(safe_get('weight_g', '200')); // grams
$density_base = floatval(safe_get('density_base', $defaults['density_base']));
$density_hardener = floatval(safe_get('density_hardener', $defaults['density_hardener']));
$density_solvent = floatval(safe_get('density_solvent', $defaults['density_solvent']));

// solvent percent: for materials without solvent, default to 0; otherwise allow selection
$solvent_percent = floatval(safe_get('solvent_percent', $materials[$selected_material]['solvent_range'][0]));

// If there is a ratio override from user (optional)
$ratio_override_base = safe_get('ratio_base', '');
$ratio_override_hard = safe_get('ratio_hard', '');
if ($ratio_override_base !== '' && $ratio_override_hard !== '') {
    $ratio_base = floatval($ratio_override_base);
    $ratio_hard = floatval($ratio_override_hard);
} else {
    $ratio = $materials[$selected_material]['ratio'];
    if ($ratio === null) {
        $ratio_base = null;
        $ratio_hard = null;
    } else {
        $ratio_base = $ratio[0];
        $ratio_hard = $ratio[1];
    }
}

// perform calculations
$results = null;
function round_sig($v, $dec=2) {
    return round($v, $dec);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Convert base mass -> volume (mL)
    $volume_base_ml = $density_base > 0 ? ($weight_g / $density_base) : 0.0;

    // Hardener volume (if ratio given)
    if ($ratio_base !== null && $ratio_base > 0) {
        $volume_hardener_ml = $volume_base_ml * ($ratio_hard / $ratio_base);
    } else {
        $volume_hardener_ml = 0.0;
    }

    // Solvent volume as percentage of base volume (user-specified %)
    $volume_solvent_ml = $volume_base_ml * ($solvent_percent / 100.0);

    // convert volumes to grams using densities
    $mass_base_g = $weight_g;
    $mass_hardener_g = $volume_hardener_ml * $density_hardener;
    $mass_solvent_g = $volume_solvent_ml * $density_solvent;

    // totals
    $total_volume_ml = $volume_base_ml + $volume_hardener_ml + $volume_solvent_ml;
    $total_mass_g = $mass_base_g + $mass_hardener_g + $mass_solvent_g;

    $results = [
        'volume_base_ml' => $volume_base_ml,
        'volume_hardener_ml' => $volume_hardener_ml,
        'volume_solvent_ml' => $volume_solvent_ml,
        'mass_hardener_g' => $mass_hardener_g,
        'mass_solvent_g' => $mass_solvent_g,
        'total_volume_ml' => $total_volume_ml,
        'total_mass_g' => $total_mass_g,
    ];
}
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Калькулятор смешивания красок — mass → volume → mix</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <style>
        body { font-family: Arial, Helvetica, sans-serif; max-width:900px; margin:20px auto; padding:10px; line-height:1.4; }
        label { display:block; margin-top:10px; font-weight:600; }
        input[type="text"], input[type="number"], select { padding:6px; width:100%; max-width:320px; box-sizing:border-box; }
        .row { display:flex; gap:12px; flex-wrap:wrap; align-items:center; margin-top:8px; }
        .card { border:1px solid #ddd; padding:12px; border-radius:8px; margin-top:12px; background:#fafafa; }
        .small { font-size:0.9em; color:#555; }
        button { padding:10px 14px; margin-top:12px; border-radius:6px; cursor:pointer; }
        .result { background:#eef; padding:10px; border-radius:8px; margin-top:12px; }
        .grid { display:grid; grid-template-columns: 1fr 1fr; gap:12px; }
        @media (max-width:600px) { .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <h1>Калькулятор смешивания красок</h1>
    <p class="small">Вводи массу базового компонента (г), указывай плотности по ТД, выбирай материал и процент растворителя — страница посчитает объёмы и массы компонентов.</p>

    <form method="post" id="mixForm">
        <label>Материал</label>
        <select name="material" id="material" onchange="onMaterialChange()">
            <?php foreach ($materials as $key => $m): ?>
                <option value="<?php echo htmlspecialchars($key) ?>" <?php echo ($selected_material === $key) ? 'selected' : '' ?>>
                    <?php echo htmlspecialchars($m['label']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <div class="grid">
            <div>
                <label>Масса базового компонента (г)</label>
                <input type="number" step="0.01" name="weight_g" id="weight_g" value="<?php echo htmlspecialchars($weight_g) ?>" required>
            </div>

            <div>
                <label>Плотность базового компонента (g/mL)</label>
                <input type="number" step="0.001" name="density_base" id="density_base" value="<?php echo htmlspecialchars($density_base) ?>" required>
                <div class="small">Примеры: краска ~1.1–1.4, отвердитель ~1.0, растворитель ~0.85–0.95</div>
            </div>
        </div>

        <div class="grid">
            <div>
                <label>Плотность отвердителя (g/mL)</label>
                <input type="number" step="0.001" name="density_hardener" id="density_hardener" value="<?php echo htmlspecialchars($density_hardener) ?>">
            </div>
            <div>
                <label>Плотность растворителя (g/mL)</label>
                <input type="number" step="0.001" name="density_solvent" id="density_solvent" value="<?php echo htmlspecialchars($density_solvent) ?>">
            </div>
        </div>

        <div class="card">
            <label>Соотношение (по объёму) базовый : отвердитель</label>
            <div class="row">
                <input type="number" name="ratio_base" id="ratio_base" step="0.01" style="max-width:120px"
                       value="<?php echo ($ratio_base !== null) ? htmlspecialchars($ratio_base) : '' ?>">
                <span style="align-self:center"> : </span>
                <input type="number" name="ratio_hard" id="ratio_hard" step="0.01" style="max-width:120px"
                       value="<?php echo ($ratio_hard !== null) ? htmlspecialchars($ratio_hard) : '' ?>">
                <div class="small">Если поле пустое — отвердитель не учитывается (например, для обычной краски).</div>
            </div>

            <label style="margin-top:10px">Процент растворителя (от объёма базового) — выбери или введите</label>
            <div class="row">
                <select name="solvent_percent" id="solvent_percent" style="max-width:140px">
                    <?php
                    // prepare list of candidate percents
                    $cands = [0,5,10,15,20,25,30,40,50,60,70];
                    foreach ($cands as $c) {
                        $sel = ($solvent_percent == $c) ? 'selected' : '';
                        echo "<option value=\"$c\" $sel>$c %</option>";
                    }
                    ?>
                </select>
                <input type="number" name="solvent_percent_custom" id="solvent_percent_custom" step="0.1" placeholder="или введите %" style="max-width:140px">
            </div>
            <div class="small">Например: для верниса 5–10%; для аппрэта 15–30%; для лака колёс — обычно 0%.</div>
        </div>

        <div class="row">
            <button type="submit">Посчитать</button>
            <button type="button" onclick="fillExample()">Пример: 200 g краски</button>
        </div>
    </form>

    <?php if ($results !== null): ?>
        <div class="result">
            <h3>Результаты</h3>
            <p><strong>Материал:</strong> <?php echo htmlspecialchars($materials[$selected_material]['label']) ?></p>
            <ul>
                <li>Масса базового: <strong><?php echo round_sig($mass_base_g,2) ?> г</strong></li>
                <li>Объём базового: <strong><?php echo round_sig($results['volume_base_ml'],2) ?> мл</strong> (<?php echo round_sig($density_base,3) ?> g/mL)</li>
                <?php if ($ratio_base !== null && $ratio_base>0): ?>
                    <li>Отвердитель: <?php echo htmlspecialchars($ratio_base) ?>:<?php echo htmlspecialchars($ratio_hard) ?> (объём) →
                        <strong><?php echo round_sig($results['volume_hardener_ml'],2) ?> мл</strong>
                        = <strong><?php echo round_sig($results['mass_hardener_g'],2) ?> г</strong> (плотность <?php echo round_sig($density_hardener,3) ?> g/mL)
                    </li>
                <?php endif; ?>
                <?php if ($solvent_percent>0): ?>
                    <li>Растворитель: <strong><?php echo round_sig($results['volume_solvent_ml'],2) ?> мл</strong> (<?php echo $solvent_percent ?>% от объёма базового)
                        = <strong><?php echo round_sig($results['mass_solvent_g'],2) ?> г</strong> (плотность <?php echo round_sig($density_solvent,3) ?> g/mL)
                    </li>
                <?php endif; ?>
                <li>Итого объём: <strong><?php echo round_sig($results['total_volume_ml'],2) ?> мл</strong></li>
                <li>Итого масса: <strong><?php echo round_sig($results['total_mass_g'],2) ?> г</strong></li>
            </ul>
            <div class="small">Проверь значения плотностей и проценты по твоим техническим документам — результаты зависят от них.</div>
        </div>
    <?php endif; ?>

<script>
    // JS: небольшая доделка UX: если пользователь ввёл кастомный процент — подставим его в основной селектор перед отправкой
    document.getElementById('mixForm').addEventListener('submit', function(e){
        var custom = parseFloat(document.getElementById('solvent_percent_custom').value);
        if (!isNaN(custom)) {
            // создаём скрытое поле или перезаписываем существующее
            var sel = document.getElementById('solvent_percent');
            // добавим/перезапишем option
            var optExists = false;
            for (var i=0;i<sel.options.length;i++){
                if (parseFloat(sel.options[i].value) === custom) { optExists = true; sel.options[i].selected = true; break;}
            }
            if (!optExists) {
                var o = document.createElement('option');
                o.value = custom; o.text = custom + ' %'; o.selected = true;
                sel.appendChild(o);
            }
        }
    });

    // on material change: prefill ratio and suggested solvent percent
    var materials = <?php echo json_encode($materials); ?>;
    function onMaterialChange(){
        var m = document.getElementById('material').value;
        var info = materials[m];
        // fill ratio if available
        if (info && info.ratio !== null) {
            document.getElementById('ratio_base').value = info.ratio[0];
            document.getElementById('ratio_hard').value = info.ratio[1];
        } else {
            document.getElementById('ratio_base').value = '';
            document.getElementById('ratio_hard').value = '';
        }
        // set suggested solvent percent
        if (info && info.solvent_range) {
            var suggested = info.solvent_range[0];
            var sel = document.getElementById('solvent_percent');
            var found = false;
            for (var i=0;i<sel.options.length;i++){
                if (parseFloat(sel.options[i].value) === suggested) { sel.options[i].selected = true; found = true; break; }
            }
            if (!found) {
                // add option
                var o = document.createElement('option'); o.value = suggested; o.text = suggested + ' %'; o.selected = true; sel.appendChild(o);
            }
            document.getElementById('solvent_percent_custom').value = '';
        }
    }

    function fillExample(){
        document.getElementById('material').value = 'paint';
        document.getElementById('weight_g').value = 200;
        document.getElementById('density_base').value = 1.20;
        document.getElementById('density_hardener').value = 1.00;
        document.getElementById('density_solvent').value = 0.90;
        document.getElementById('solvent_percent').value = 50;
    }

    // init
    onMaterialChange();
</script>

</body>
</html>
