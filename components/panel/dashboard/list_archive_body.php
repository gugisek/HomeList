<?php
// Archiwum jednej (zwykłej) listy – treść #hl_morph_list w todo.php (?list=ID&view=archive).
// Wymaga: $la_rows (zadania z archiwum, najnowsze pierwsze), $la_active (tytuły czekające na liście), $list_shared.
// Każde zadanie można „dodać ponownie” (scripts/dashboard/readd.php) – np. rzecz z listy zakupów.

if (!$la_rows) {
    echo '<li class="hl-empty">
            <span class="hl-empty-ico">'.hl_icon('archive', '').'</span>
            <h3>Archiwum listy jest puste</h3>
            <p>Trafiają tu zadania z tej listy po jednym dniu od wykonania i te zarchiwizowane ręcznie. Stąd dodasz je ponownie jednym kliknięciem.</p>
          </li>';
    return;
}

$la_key = fn($title) => mb_strtolower(trim((string)$title), 'UTF-8');

// najczęściej powtarzane rzeczy – szybkie dodawanie bez szukania po dniach
$freq = [];
foreach ($la_rows as $row) {
    $k = $la_key($row['title']);
    if (!isset($freq[$k])) $freq[$k] = ['id' => (int)$row['id'], 'title' => $row['title'], 'count' => 0];
    $freq[$k]['count']++;
}
$freq = array_filter($freq, fn($f) => $f['count'] >= 2);
uasort($freq, fn($a, $b) => $b['count'] <=> $a['count']);
$freq = array_slice($freq, 0, 12, true);

if ($freq) {
    echo '<li class="la-freq mt-1 mb-4" data-key="freq">
            <p class="hl-eyebrow mb-2 px-1">Często dodawane</p>
            <div class="flex flex-wrap gap-2">';
    foreach ($freq as $k => $f) {
        $on = isset($la_active[$k]);
        echo '<button type="button" data-title="'.hl_e($k).'" '.($on ? 'disabled title="Już jest na liście"' : 'onclick="laReadd('.$f['id'].', this)" title="Dodaj ponownie"').' class="la-chip inline-flex items-center gap-1.5 max-w-full rounded-full pl-2.5 pr-3 py-1.5 text-sm font-medium duration-150 '.($on
                ? 'bg-green-400/10 text-green-600 dark:text-green-400 cursor-default'
                : 'bg-white dark:bg-[#2f2f2f] text-gray-800 dark:text-gray-200 border border-black/10 dark:border-white/5 shadow-sm hover:bg-green-400 hover:text-white hover:border-transparent active:scale-95').'">'
            .hl_icon($on ? 'check' : 'plus', 'size-4 flex-none', '2.2')
            .'<span class="truncate">'.hl_e($f['title']).'</span>
              <span class="flex-none text-xs opacity-60">'.$f['count'].'×</span>
            </button>';
    }
    echo '</div></li>';
}

// dni wykonania / archiwizacji
$today_ymd = date('Y-m-d');
$day = null;
foreach ($la_rows as $row) {
    $date = date('Y-m-d', strtotime($row['done_date']));
    if ($date !== $day) {
        $day = $date;
        $label = hl_relative_day($date, $today_ymd) === hl_day_name($date)
            ? hl_long_date($date)
            : hl_relative_day($date, $today_ymd).', '.(int)date('j', strtotime($date)).' '.hl_month_name(date('n', strtotime($date)));
        echo '<li class="la-day flex items-center gap-2 px-1 pt-4 pb-1" data-day="'.$date.'">
                <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200 first-letter:uppercase">'.hl_e($label).'</h3>
              </li>';
    }

    $id = (int)$row['id'];
    $archived = (int)$row['status_id'] === 4;
    $on = isset($la_active[$la_key($row['title'])]);
    $who = $archived ? '' : ($row['done_name'] ?: '');
    $meta = ($archived ? 'Zarchiwizowane' : 'Zrobione').($who && $list_shared ? ' przez '.$who : '');
    $desc = trim((string)$row['description']);

    echo '<li data-key="e'.$id.'" data-day="'.$date.'" data-title="'.hl_e($la_key($row['title'])).'" onclick="openPopupDetailsElement('.$id.')" class="la-item group relative flex items-center gap-3 my-1.5 py-2.5 pl-3 pr-2.5 sm:mx-0 -mx-4 rounded-2xl bg-white dark:bg-[#2f2f2f] border border-black/10 dark:border-white/5 shadow-sm hover:shadow-md transition-[box-shadow,transform] duration-200 md:hover:scale-[1.01] active:scale-[0.98] cursor-pointer">
            <span class="flex size-[1.6rem] flex-none items-center justify-center rounded-full '.($archived ? 'bg-amber-400/15 text-amber-500' : 'bg-green-400/90 text-white').'">'.hl_icon($archived ? 'archive' : 'check', 'size-3.5', '2.5').'</span>
            <div class="min-w-0 flex-1">
              <h2 class="text-sm font-medium text-gray-700 dark:text-gray-300 truncate">'.hl_e($row['title']).'</h2>
              <p class="flex items-center gap-1.5 text-xs text-gray-400 mt-0.5 min-w-0">'
                .(!empty($row['link_url']) ? '<span class="flex-none text-sky-400">'.hl_icon('link', 'size-3.5', '1.8').'</span>' : '')
                .'<span class="truncate">'.hl_e($meta).($desc !== '' ? ' · '.hl_e(mb_substr($desc, 0, 120)) : '').'</span>
              </p>
            </div>';
    if ($on) {
        echo '<span class="flex-none inline-flex items-center gap-1 rounded-full px-2.5 py-1.5 text-xs font-medium text-green-600 bg-green-400/10 dark:text-green-400" title="Ta rzecz już czeka na liście">'.hl_icon('check', 'size-3.5', '2.5').'Na liście</span>';
    } else {
        echo '<button type="button" onclick="event.stopPropagation(); laReadd('.$id.', this)" title="Dodaj ponownie na listę" class="hl-btn hl-btn-soft hl-btn-sm flex-none !pl-2.5 hover:!bg-green-400 hover:!text-white">'.hl_icon('plus', '', '2.2').'<span class="sm:hidden">Dodaj</span><span class="hidden sm:inline">Dodaj ponownie</span></button>';
    }
    echo '</li>';
}

if (count($la_rows) >= HL_LIST_ARCHIVE_LIMIT) {
    echo '<li class="la-more text-center text-xs text-gray-400 pt-4">Pokazano '.HL_LIST_ARCHIVE_LIMIT.' ostatnich zadań z archiwum.</li>';
}
echo '<li class="la-none hidden hl-empty">
        <span class="hl-empty-ico">'.hl_icon('archive', '').'</span>
        <h3>Nic nie znaleziono</h3>
        <p>W archiwum tej listy nie ma niczego o takiej nazwie.</p>
      </li>';
