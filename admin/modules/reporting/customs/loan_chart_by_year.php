<?php
/**
 *
 * Copyright (C) 2007,2008  Arie Nugraha (dicarve@yahoo.com)
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301  USA
 *
 */

/**
*
* Grafik Peminjaman per Tahun oleh Ruswandi, S.T. 
* (www.sukabumikode.com | sukabumikode@gmail.com) 
*
*/

// key to authenticate
define('INDEX_AUTH', '1');

// main system configuration
require '../../../../sysconfig.inc.php';
// IP based access limitation
require LIB.'ip_based_access.inc.php';
do_checkIP('smc');
do_checkIP('smc-reporting');
// start the session
require SB.'admin/default/session.inc.php';
require SB.'admin/default/session_check.inc.php';
// privileges checking
$can_read = utility::havePrivilege('reporting', 'r');
$can_write = utility::havePrivilege('reporting', 'w');

if (!$can_read) {
    die('<div class="errorBox">'.__('You don\'t have enough privileges to access this area!').'</div>');
}

require SIMBIO.'simbio_GUI/form_maker/simbio_form_element.inc.php';

$page_title = 'Library Visitor Report';
$reportView = false;
if (isset($_GET['reportView'])) {
    $reportView = true;
}

if (!$reportView) {
    ?>
    <!-- filter -->
    <fieldset>
        <div class="per_title">
            <h2><?php echo __('Laporan Grafik Peminjaman'); ?></h2>
        </div>
       
    </fieldset>
    <!-- filter end -->
    <iframe name="reportView" id="reportView" src="<?php echo $_SERVER['PHP_SELF'].'?reportView=true'; ?>" frameborder="0" style="width: 100%; height: 1000px;"></iframe>
    <?php
} else {
    ob_start();
    // years array
    $years['2017'] = __('2017');
    $years['2018'] = __('2018');
    $years['2019'] = __('2019');
    $years['2020'] = __('2020');
    $years['2021'] = __('2021');	
    $years['2022'] = __('2022');
	$years['2023'] = __('2023');
	$years['2024'] = __('2024');
    function generateRandomColors()
    {
        @mt_srand((double)microtime()*1000000);
        $_c = '';
        while(strlen($_c)<6){ $_c .= sprintf("%02X", mt_rand(0, 255)); }
        return $_c;
    }


    // table start

  // year
    $selected_year = date('Y');
    if (isset($_GET['year']) AND !empty($_GET['year'])) {
        $selected_year = (integer)$_GET['year'];
    }

    ?>

    <?php
    $row_class = 'alterCellPrinted';
    $output = '<table align="center" class="border" style="width: 100%;" cellpadding="3" cellspacing="0">';

    // header
    $output .= '<tr>';
    $output .= '<td class="dataListHeaderPrinted">'.__('Member Type').'</td>';
    foreach ($years as $year_num => $year) {
        $total_month[$year_num] = 0;
        $output .= '<td class="dataListHeaderPrinted">'.$year.'</td>';
    }
    $output .= '</tr>';



    // get member type data from databse
    $_q = $dbs->query("SELECT member_type_id, member_type_name FROM mst_member_type LIMIT 100");
    while ($_d = $_q->fetch_row()) {
        $member_types[$_d[0]] = $_d[1];
    }
    $r = 1;
    // count library member visitor each month
    foreach ($member_types as $id => $member_type) {
        $row_class = ($r%2 == 0)?'alterCellPrinted':'alterCellPrinted2';
        $output .= '<tr>';
        $output .= '<td class="'.$row_class.'">'.$member_type.'</td>'."\n";
        $outvisit .= '{';
        $outvisit .= 'fillColor : "#'.generateRandomColors().'",';
        $outvisit .= 'title: "'.$member_type.'",';
        $outvisit .= 'data:[';
        foreach ($years as $year_num => $year) {
            $sql_str = "SELECT COUNT(loan_id) FROM loan AS Ln
            INNER JOIN (member AS m LEFT JOIN mst_member_type AS mt ON m.member_type_id=mt.member_type_id) ON m.member_id=Ln.member_id
            WHERE m.member_type_id=$id AND Ln.loan_date LIKE '$year-%'";
            $visitor_q = $dbs->query($sql_str);
            $visitor_d = $visitor_q->fetch_row();
            if ($visitor_d[0] > 0) {
                $output .= '<td class="'.$row_class.'"><strong style="font-size: 1.5em;">'.$visitor_d[0].'</strong></td>';
                $outvisit .= $visitor_d[0].',';
            } else {
                $output .= '<td class="'.$row_class.'"><span style="color: #ff0000;">'.$visitor_d[0].'</span></td>';
                $outvisit .= $visitor_d[0].',';
            }
            $total_month[$year_num] += $visitor_d[0];
        }
        $outvisit .= ']},';
        $output .= '</tr>';
        $r++;
    }


    // total for each month
    $output .= '<tr>';
    $output .= '<td class="dataListHeaderPrinted">'.__('Total Peminjaman / Tahun').'</td>';
    foreach ($years as $year_num => $year) {
        $output .= '<td class="dataListHeaderPrinted">'.$total_month[$year_num].'</td>';
    }
    $output .= '</tr>';

    $output .= '</table>';

    // print out
    echo '<div class="printPageInfo">Grafik Peminjaman Per Tahun</strong> <a class="printReport" onclick="window.print()" href="#">'.__('Print Current Page').'</a></div>'."\n";

    ?>
    <center><h2>Grafik Peminjaman Per Tahun</h2></center>

    <!-- chart add by ido alit -->
    <!-- Modified for SLiMS 8 by Ruswan -->

    <canvas id="chart" height="300" width="1100">Browser kamu tidak mendukung canvas element! Silahkan update browser anda!</canvas>
    <div id="lChart" style="padding: 6px 10px; border: 1px solid #ccc; margin: 10px 0;"></div>
    <script src="<?php echo JWB; ?>chartjs/Chart.min.js"></script>
    <script>
        var barChartData = {
            labels : [
            <?php
            foreach ($years as $year_num => $year) {
                $total_month[$year_num] = 0;
                echo '"'.$year.'", ';
            }
            ?>
            ],
            datasets : [<?php echo $outvisit;?>]
        }
        var myLine = new Chart(document.getElementById("chart").getContext("2d")).Bar(barChartData);

        legend(document.getElementById("lChart"), barChartData);
        function legend(parent, data) {
            parent.className = 'legend';
            var datas = data.hasOwnProperty('datasets') ? data.datasets : data;

            datas.forEach(function(d) {
                var title = document.createElement('span');
                title.className = 'per_title';
            //title.style.background = d.hasOwnProperty('fillColor') ? d.fillColor : d.color;
            var borderColor = d.hasOwnProperty('fillColor') ? d.fillColor : d.color;
            title.style.borderLeft = '20px solid' + borderColor;
            title.style.padding = '0px 5px';
            title.style.margin = '5px';
            title.style.color = '#333';
            parent.appendChild(title);

            var text = document.createTextNode(d.title);
            title.appendChild(text);
        });
        }


    </script>
    <br/><br/>
    <?php
    echo $output;

    $content = ob_get_clean();
    // include the page template
    require SB.'/admin/'.$sysconf['admin_template']['dir'].'/printed_page_tpl.php';
}
