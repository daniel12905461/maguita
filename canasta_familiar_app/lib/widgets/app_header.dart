import 'package:flutter/material.dart';

import '../state/app_state.dart';

class AppHeader extends StatelessWidget implements PreferredSizeWidget {
  const AppHeader({
    super.key,
    required this.estado,
    required this.onAdministracion,
    required this.onConfiguracion,
    required this.onCerrarSesion,
  });

  final AppState estado;
  final VoidCallback onAdministracion;
  final VoidCallback onConfiguracion;
  final VoidCallback onCerrarSesion;

  @override
  Size get preferredSize => const Size.fromHeight(kToolbarHeight);

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);

    return AppBar(
      backgroundColor: theme.colorScheme.surface,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      leading: Padding(
        padding: const EdgeInsets.only(left: 12),
        child: Center(
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 4),
            decoration: BoxDecoration(
              color: theme.colorScheme.primaryContainer,
              borderRadius: BorderRadius.circular(8),
            ),
            child: Text(
              'Ca',
              style: TextStyle(
                color: theme.colorScheme.onPrimaryContainer,
                fontWeight: FontWeight.bold,
              ),
            ),
          ),
        ),
      ),
      title: const Text('caserita'),
      actions: [
        CircleAvatar(
          radius: 16,
          backgroundColor: theme.colorScheme.primaryContainer,
          child: Text(
            estado.inicialUsuario,
            style: TextStyle(color: theme.colorScheme.onPrimaryContainer),
          ),
        ),
        PopupMenuButton<String>(
          tooltip: 'Opciones',
          onSelected: (valor) {
            switch (valor) {
              case 'admin':
                onAdministracion();
                break;
              case 'config':
                onConfiguracion();
                break;
              case 'salir':
                onCerrarSesion();
                break;
            }
          },
          itemBuilder: (context) => [
            if (estado.esAdministrador)
              const PopupMenuItem(value: 'admin', child: Text('Ingresar')),
            const PopupMenuItem(value: 'config', child: Text('Configuración')),
            const PopupMenuItem(value: 'salir', child: Text('Cerrar sesión')),
          ],
        ),
      ],
    );
  }
}
