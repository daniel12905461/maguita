import 'package:flutter/material.dart';

import 'config/app_colores.dart';
import 'services/api_service.dart';
import 'services/sesion_service.dart';
import 'state/app_state.dart';
import 'views/admin_view.dart';
import 'views/carrito_view.dart';
import 'views/catalogo_view.dart';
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
      theme: AppColores.tema,
      home: AnimatedBuilder(
        animation: widget.estado,
        builder: (context, _) {
          if (_administracion) {
            return AdminView(
              onVolver: () => setState(() => _administracion = false),
            );
          }

          final enBusquedaCatalogo =
              widget.estado.busquedaActiva && widget.estado.indicePestana == 0;
          return Scaffold(
            appBar: enBusquedaCatalogo
                ? null
                : AppHeader(
                    estado: widget.estado,
                    onAdministracion: () =>
                        setState(() => _administracion = true),
                    onConfiguracion: () {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(
                          content: Text('Configuración disponible próximamente.'),
                        ),
                      );
                    },
                    onCerrarSesion: _cerrarSesion,
                  ),
            body: SafeArea(
              top: enBusquedaCatalogo,
              bottom: false,
              child: IndexedStack(
                index: widget.estado.indicePestana,
                children: [
                  CatalogoView(estado: widget.estado),
                  CarritoTab(estado: widget.estado),
                ],
              ),
            ),
            bottomNavigationBar: BottomNav(estado: widget.estado),
          );
        },
      ),
    );
  }
}
