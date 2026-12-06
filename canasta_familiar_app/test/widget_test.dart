import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

import 'package:canasta_familiar_app/services/api_service.dart';
import 'package:canasta_familiar_app/services/sesion_service.dart';
import 'package:canasta_familiar_app/models/carrito_item.dart';
import 'package:canasta_familiar_app/models/producto.dart';
import 'package:canasta_familiar_app/models/unidad_venta.dart';
import 'package:canasta_familiar_app/views/login_view.dart';
import 'package:canasta_familiar_app/state/app_state.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  test('el subtotal del carrito usa el precio de la unidad elegida', () {
    final producto = Producto(
      id: 1,
      nombre: 'Lenteja',
      codigoProducto: 'LEN-1',
      imagen: 'lenteja.jpg',
      estado: 'disponible',
      existencias: '10',
      existenciasMinimas: '2',
    );
    final unidad = UnidadVenta(
      id: 1,
      unidadId: 1,
      nombre: 'libra',
      simbolo: 'lb',
      tipo: 'peso',
      factor: '1',
      precio: '2.50',
    );

    final item = CarritoItem(producto: producto, unidad: unidad, cantidad: 2);

    expect(item.subtotal, 5.0);
    expect(item.clave, '1:1');
  });

  testWidgets('la pantalla de login muestra los campos y botones', (
    tester,
  ) async {
    SharedPreferences.setMockInitialValues({});
    final almacen = await SesionService.create();
    final estado = AppState(
      ApiService(baseUrl: 'http://localhost/api'),
      almacen,
    );

    await tester.pumpWidget(MaterialApp(home: LoginView(estado: estado)));

    expect(find.text('caserita'), findsOneWidget);
    expect(find.text('Correo'), findsOneWidget);
    expect(find.text('Contraseña'), findsOneWidget);
    expect(find.text('Ingresar'), findsOneWidget);
    expect(find.text('Registrarse'), findsOneWidget);
  });
}
