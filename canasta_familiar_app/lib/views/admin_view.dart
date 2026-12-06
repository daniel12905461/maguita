import 'package:flutter/material.dart';

class AdminView extends StatelessWidget {
  const AdminView({super.key, required this.onVolver});

  final VoidCallback onVolver;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Panel de administración'),
        leading: IconButton(
          icon: const Icon(Icons.arrow_back),
          onPressed: onVolver,
        ),
      ),
      body: Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(Icons.admin_panel_settings_outlined, size: 64),
              const SizedBox(height: 16),
              const Text(
                'Panel de administración',
                style: TextStyle(fontSize: 20, fontWeight: FontWeight.bold),
              ),
              const SizedBox(height: 8),
              const Text(
                'La gestión de productos, inventario, usuarios y reportes se habilitará en el módulo 2.5.',
                textAlign: TextAlign.center,
              ),
              const SizedBox(height: 20),
              FilledButton(
                onPressed: onVolver,
                child: const Text('Volver a caserita'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
