/*
*
* Backpack Crud / List
*
*/

jQuery(function ($) {

  'use strict';
  var paths = location.pathname.split('/');
  if (paths[paths.length - 1] === 'product') {
    $('#crudTable').wrap("<div class='productsTable-wrapper'></div>")
  }
  var table = $('#example').DataTable();
  console.log(table);
  // $('#crudTable').dataTable( {
  //   "formatNumber": function ( toFormat ) {
  //     console.log(toFormat);
  //     // return toFormat.toString().replace(
  //     //   /,/g, ""
  //     // );
  //   }
  // });

});
