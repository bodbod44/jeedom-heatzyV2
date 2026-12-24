/* This file is part of Jeedom.
 *
 * Jeedom is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Jeedom is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
 */
$('#bt_healthHeatzy').on('click', function () {
  $('#md_modal').dialog({title: "{{Santé}}"});
  $('#md_modal').load('index.php?v=d&plugin=heatzy&modal=health').dialog('open');
});

$('#bt_debugHeatzy').on('click', function () {
  $('#md_modal').dialog({title: "{{Debug}}"});
  $('#md_modal').load('index.php?v=d&plugin=heatzy&modal=debug').dialog('open');
});

$('#bt_scheduler').on('click', function () {
  $('#md_modal').dialog({title: "{{Tâches programmées}}"});
  $('#md_modal').load('index.php?v=d&plugin=heatzy&modal=scheduler').dialog('open');
});

$('#bt_groups').on('click', function () {
  $('#md_modal').dialog({title: "{{Groupes Heatzy}}"});
  $('#md_modal').load('index.php?v=d&plugin=heatzy&modal=groups').dialog('open');
});

$('#bt_planning').on('click', function () {
  params = new URLSearchParams(document.location.search);
  //id = params.get("id");
  $('#md_modal').dialog({title: "{{Planning (lecture seule)}}"});
  $('#md_modal').load('index.php?v=d&plugin=heatzy&modal=planning&id='+params.get("id")).dialog('open');
});

$("#table_cmd").sortable({axis: "y", cursor: "move", items: ".cmd", placeholder: "ui-state-highlight", tolerance: "intersect", forcePlaceholderSize: true});
/*
 * Fonction pour l'ajout de commande, appellé automatiquement par plugin.template
 */
function addCmdToTable(_cmd) {
    if (!isset(_cmd)) {
        var _cmd = {configuration: {}};
    }
    if (!isset(_cmd.configuration)) {
        _cmd.configuration = {};
    }

    var tr = '<tr class="cmd" data-cmd_id="' + init(_cmd.id) + '">';
    tr += '<td>';
    tr += '<span class="cmdAttr" data-l1key="id"></span>';
    tr += '</td>';
    tr += '<td>';
    tr += '<input class="cmdAttr form-control input-sm" data-l1key="name" style="width : 200px;" placeholder="{{Nom}}">';
    tr += '</td>';
    tr += '<td>';
    //tr += '<span class="type" type="' + init(_cmd.type) + '">' + jeedom.cmd.availableType() + '</span>';
    //tr += '<span class="subType" subType="' + init(_cmd.subType) + '"></span>';
   	tr += init(_cmd.type) + " / " + init(_cmd.subType) ;
    tr += '</td>';
    tr += '<td>';
    tr += '<span class="cmdAttr" data-l1key="htmlstate"></span>';
    //tr += '<span class="cmdAttr" data-l1key="unite"></span>';
    tr += '</td>';
    tr += '<td>';
    var class_inutile = '' ;
    if ( init(_cmd.logicalId) == 'IsOnLine' ||
         init(_cmd.logicalId) == 'mode' ||
         init(_cmd.logicalId) == 'CurMode' ||
         init(_cmd.logicalId) == 'ProgOn' ||
         init(_cmd.logicalId) == 'ProgOff' ||
         init(_cmd.logicalId) == 'LockOn' ||
         init(_cmd.logicalId) == 'LockOff' ||
         init(_cmd.logicalId) == 'WindowSwitchOn' ||
         init(_cmd.logicalId) == 'WindowSwitchOff' ||
         init(_cmd.logicalId) == 'Tendance' ||
         init(_cmd.logicalId) == 'derog_time_vacances' ||
         init(_cmd.logicalId) == 'derog_time_boost' ||
         init(_cmd.logicalId) == 'cur_power' ||
         init(_cmd.logicalId) == 'cur_current' ||
         init(_cmd.logicalId) == 'cur_voltage'

       )
        class_inutile = 'class_ExclureBodbod' ;
    if ( init(_cmd.logicalId) != 'refresh')
        tr += '<span class="' + class_inutile + '"><label class="checkbox-inline ' + class_inutile + '"><input type="checkbox" class="cmdAttr checkbox-inline" data-l1key="isVisible" checked/>{{Afficher}}</label></span> ';
    tr += '</td>';
    tr += '<td>';
    if ( init(_cmd.type) == 'info' && ( init(_cmd.subType) == "numeric" || init(_cmd.subType) == "binary" ) )
        tr += '<span><label class="checkbox-inline"><input type="checkbox" class="cmdAttr checkbox-inline" data-l1key="isHistorized" checked/>{{Historiser}}</label></span> ';
    tr += '</td>';
    tr += '<td>';
    tr += '<a class="btn btn-default btn-xs cmdAction expertModeVisible" data-action="configure"><i class="fa fa-cogs"></i></a> ';
    if( init(_cmd.type) == 'action' )  
        tr += '<a class="btn btn-default btn-xs cmdAction" data-action="test"><i class="fa fa-rss"></i> {{Tester}}</a>';
    tr += '<i class="fa fa-minus-circle pull-right cmdAction cursor" data-action="remove"></i>';
    tr += '</td>';
    tr += '</tr>';
    $('#table_cmd tbody').append(tr);
    $('#table_cmd tbody tr:last').setValues(_cmd, '.cmdAttr');
    if (isset(_cmd.type)) {
        $('#table_cmd tbody tr:last .cmdAttr[data-l1key=type]').value(init(_cmd.type));
    }
    jeedom.cmd.changeType($('#table_cmd tbody tr:last'), init(_cmd.subType));
}

function printEqLogic(_eqLogic) {
    let valeur_cloud = (_eqLogic.configuration && _eqLogic.configuration.Active_cloud) ? _eqLogic.configuration.Active_cloud : null;

    if (valeur_cloud == 1) {
        $('#voyant_statut_cloud').html('<i class="fas fa-circle" style="color: #2ecc71; font-size: 1.1em;" title="{{OK}}"></i>');
    } else {
        $('#voyant_statut_cloud').html('<i class="fas fa-circle" style="color: #e74c3c; font-size: 1.1em;" title="{{Erreur}}"></i>');
    }
  
    let valeur_local = (_eqLogic.configuration && _eqLogic.configuration.Active_local) ? _eqLogic.configuration.Active_local : null;

    if (valeur_local == 1) {
        $('#voyant_statut_local').html('<i class="fas fa-circle" style="color: #2ecc71; font-size: 1.1em;" title="{{OK}}"></i>');
    } else {
        $('#voyant_statut_local').html('<i class="fas fa-circle" style="color: #e74c3c; font-size: 1.1em;" title="{{Erreur}}"></i>');
    }
}