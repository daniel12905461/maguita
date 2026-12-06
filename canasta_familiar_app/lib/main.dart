import 'package:flutter/material.dart';

import 'services/api_service.dart';
import 'services/sesion_service.dart';
import 'state/app_state.dart';
import 'views/admin_view.dart';
import 'views/carrito_view.dart';
import 'views/catalogo_view.dart';
import 'views/login_view.dart';
import 'widgets/app_header.dart';
import 'widgets/bottom_nav.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final sesion = await SesionService.create();
  final estado = AppState(ApiService(), sesion);
  await estado.inicializar();
  runApp(CaseritaApp(estado: estado));
}

class CaseritaApp extends StatefulWidget {
  const CaseritaApp({super.key, required this.estado});

  final AppState estado;

  @override
  State<CaseritaApp> createState() => _CaseritaAppState();
}

class _CaseritaAppState extends State<CaseritaApp> {
  bool _administracion = false;

  Future<void> _cerrarSesion() async {
    await widget.estado.cerrarSesion();
    setState(() => _administracion = false);
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'caserita',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        useMaterial3: true,
        colorSchemeSeed: const Color(0xFF2E7D32),
      ),
      home: AnimatedBuilder(
        animation: widget.estado,
        builder: (context, _) {
          if (!widget.estado.autenticado) {
            return LoginView(estado: widget.estado);
          }

          if (_administracion) {
            return AdminView(
              onVolver: () => setState(() => _administracion = false),
            );
          }

          return Scaffold(
            appBar: AppHeader(
              estado: widget.estado,
              onAdministracion: () => setState(() => _administracion = true),
              onConfiguracion: () {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(
                    content: Text('Configuración disponible próximamente.'),
                  ),
                );
              },
              onCerrarSesion: _cerrarSesion,
            ),
            body: IndexedStack(
              index: widget.estado.indicePestana,
              children: [
                CatalogoView(estado: widget.estado),
                CarritoTab(estado: widget.estado),
              ],
            ),
            bottomNavigationBar: BottomNav(estado: widget.estado),
          );
        },
      ),
    );
  }
}
