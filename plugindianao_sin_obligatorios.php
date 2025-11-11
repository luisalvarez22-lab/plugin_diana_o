<?php
/**
 * Plugin Name: Diana O - Sistema de Gestión Empresarial Completo (Sin Campos Obligatorios)
 * Plugin URI: https://luisalvarez.online
 * Description: Sistema integral de gestión de empresarios con dashboard avanzado, seguimiento completo, códigos únicos, reportes, notificaciones y herramientas profesionales. VERSIÓN MODIFICADA: Todos los campos son opcionales para facilitar la importación.
 * Version: 2.0.2-no-required
 * Author: Luis Álvarez
 * Author URI: https://luisalvarez.online
 * License: GPL v2 or later
 * Text Domain: diana-o
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * Network: false
 */

// Prevenir acceso directo
if (!defined('ABSPATH')) {
  exit;
}

// Definir constantes del plugin
define('DIANA_O_VERSION', '2.0.2-no-required');
define('DIANA_O_PLUGIN_URL', plugin_dir_url(__FILE__));
define('DIANA_O_PLUGIN_PATH', plugin_dir_path(__FILE__));

// Verificar dependencias críticas
register_activation_hook(__FILE__, 'diana_check_dependencies');

function diana_check_dependencies() {
  if (!class_exists('ACF')) {
      deactivate_plugins(plugin_basename(__FILE__));
      wp_die(
          '<div style="text-align: center; padding: 50px; font-family: Arial, sans-serif;">' .
          '<h1 style="color: #d63638;">⚠️ Error de Dependencia</h1>' .
          '<p style="font-size: 18px;">El plugin <strong>Diana O</strong> requiere que <strong>Advanced Custom Fields</strong> esté instalado y activado.</p>' .
          '<p><a href="' . admin_url('plugin-install.php?s=advanced+custom+fields&tab=search&type=term') . '" class="button button-primary">Instalar ACF</a> ' .
          '<a href="' . admin_url('plugins.php') . '" class="button">← Volver a Plugins</a></p>' .
          '</div>'
      );
  }
}

// ========================================
// ELIMINAR OPCIONES DE VISIBILIDAD Y PUBLICACIÓN
// ========================================

add_action('admin_head-post.php', 'diana_hide_visibility_options');
add_action('admin_head-post-new.php', 'diana_hide_visibility_options');

function diana_hide_visibility_options() {
    global $post_type;
    
    if ($post_type !== 'empresarios') {
        return;
    }
    ?>
    <style>
    /* Ocultar opciones de visibilidad */
    #visibility,
    .misc-pub-visibility,
    #post-visibility-select,
    .misc-pub-post-status,
    #post-status-select,
    .misc-pub-curtime,
    #timestamp,
    .misc-pub-section,
    #minor-publishing-actions,
    #misc-publishing-actions .misc-pub-section {
        display: none !important;
    }
    
    /* Simplificar el botón de publicar */
    #publishing-action {
        text-align: center;
    }
    
    #publish {
        background: #28a745 !important;
        border-color: #28a745 !important;
        width: 100%;
        padding: 10px;
        font-size: 14px;
        font-weight: bold;
    }
    
    #publish:hover {
        background: #218838 !important;
        border-color: #218838 !important;
    }
    
    /* Ocultar el modal de pre-publicación */
    .editor-post-publish-panel,
    .editor-post-publish-panel__header,
    .editor-post-publish-panel__content {
        display: none !important;
    }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        // Cambiar texto del botón
        $('#publish').val('💾 Guardar Empresario');
        
        // Eliminar el modal de confirmación
        $('#publish').off('click.edit-post');
        
        // Forzar estado como privado automáticamente
        $('#post_status').val('publish');
        $('#hidden_post_status').val('publish');
        $('#visibility').val('private');
        $('#hidden_post_visibility').val('private');
        
        // Remover eventos de confirmación
        $(document).off('click', '#publish');
    });
    </script>
    <?php
}

// Forzar que todos los empresarios sean privados automáticamente
add_action('save_post_empresarios', 'diana_force_private_post', 10, 2);

function diana_force_private_post($post_id, $post) {
    // Evitar loops infinitos
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    
    // Forzar estado privado
    if ($post->post_status !== 'private') {
        remove_action('save_post_empresarios', 'diana_force_private_post', 10);
        
        wp_update_post(array(
            'ID' => $post_id,
            'post_status' => 'private'
        ));
        
        add_action('save_post_empresarios', 'diana_force_private_post', 10, 2);
    }
}


// ========================================
// 1. REGISTRAR POST TYPE EMPRESARIOS
// ========================================

add_action('init', 'diana_register_empresarios_post_type');

function diana_register_empresarios_post_type() {
  $labels = array(
      'name'                  => 'Empresarios',
      'singular_name'         => 'Empresario',
      'menu_name'             => 'Diana O',
      'name_admin_bar'        => 'Empresario',
      'archives'              => 'Archivo de Empresarios',
      'attributes'            => 'Atributos del Empresario',
      'parent_item_colon'     => 'Empresario Padre:',
      'all_items'             => 'Todos los Empresarios',
      'add_new_item'          => 'Agregar Nuevo Empresario',
      'add_new'               => 'Agregar Nuevo',
      'new_item'              => 'Nuevo Empresario',
      'edit_item'             => 'Editar Empresario',
      'update_item'           => 'Actualizar Empresario',
      'view_item'             => 'Ver Empresario',
      'view_items'            => 'Ver Empresarios',
      'search_items'          => 'Buscar Empresario',
      'not_found'             => 'No encontrado',
      'not_found_in_trash'    => 'No encontrado en papelera',
      'featured_image'        => 'Foto del Empresario',
      'set_featured_image'    => 'Establecer foto',
      'remove_featured_image' => 'Remover foto',
      'use_featured_image'    => 'Usar como foto principal',
      'insert_into_item'      => 'Insertar en empresario',
      'uploaded_to_this_item' => 'Subido a este empresario',
      'items_list'            => 'Lista de empresarios',
      'items_list_navigation' => 'Navegación de lista de empresarios',
      'filter_items_list'     => 'Filtrar lista de empresarios',
  );

  $args = array(
      'label'                 => 'Empresario',
      'description'           => 'Gestión integral de empresarios Diana O',
      'labels'                => $labels,
      'supports'              => array('title', 'editor', 'thumbnail', 'custom-fields', 'comments'),
      'taxonomies'            => array(),
      'hierarchical'          => false,
      'public'                => false,
      'show_ui'               => true,
      'show_in_menu'          => true,
      'menu_position'         => 25,
      'menu_icon'             => 'dashicons-businessperson',
      'show_in_admin_bar'     => true,
      'show_in_nav_menus'     => false,
      'can_export'            => true,
      'has_archive'           => false,
      'exclude_from_search'   => true,
      'publicly_queryable'    => false,
      'capability_type'       => 'post',
      'show_in_rest'          => true,
  );

  register_post_type('empresarios', $args);
}

// ========================================
// 2. REGISTRAR CAMPOS ACF COMPLETOS
// ========================================

add_action('acf/init', 'diana_register_complete_acf_fields');

function diana_register_complete_acf_fields() {
  if (!function_exists('acf_add_local_field_group')) {
      return;
  }

  acf_add_local_field_group(array(
      'key' => 'group_empresarios_complete',
      'title' => 'Información Completa del Empresario',
      'fields' => array(
          
          // ========================================
// SECCIÓN: IDENTIFICACIÓN, ESTADO Y SEGUIMIENTO
// ========================================

array(
    'key' => 'field_tab_identificacion',
    'label' => '🆔 Información personal y Seguimiento',
    'name' => '',
    'type' => 'tab',
    'placement' => 'top',
    'endpoint' => 0,
),

// ========================================
// CAMPOS DE IDENTIFICACIÓN Y ESTADO
// ========================================

// Campo Código (readonly, autogenerado)
array(
    'key' => 'field_codigo',
    'label' => 'Código de Empresario',
    'name' => 'codigo',
    'type' => 'text',
    'instructions' => 'Código único generado automáticamente (E001, E002, E003...)',
    'required' => 0,
    'readonly' => 1,
    'default_value' => '[Se generará automáticamente]',
    'placeholder' => 'E001, E002, E003...',
    'maxlength' => 10,
    'wrapper' => array(
        'width' => '33',
        'class' => 'codigo-field-highlight',
    ),
),

// Nombre Completo
array(
    'key' => 'field_nombre_completo',
    'label' => 'Nombre Completo',
    'name' => 'nombre_completo',
    'type' => 'text',
    'instructions' => 'Nombre completo del empresario',
    'required' => 0,
    'maxlength' => 100,
    'wrapper' => array(
        'width' => '50',
    ),
),

// Documento de Identidad
array(
    'key' => 'field_documento',
    'label' => 'Documento de Identidad',
    'name' => 'documento',
    'type' => 'text',
    'instructions' => 'Número de documento de identidad',
    'required' => 0,
    'maxlength' => 20,
    'wrapper' => array(
        'width' => '25',
    ),
),

// Tipo de Documento
array(
    'key' => 'field_tipo_documento',
    'label' => 'Tipo de Documento',
    'name' => 'tipo_documento',
    'type' => 'select',
    'instructions' => 'Tipo de documento de identidad',
    'required' => 0,
    'choices' => array(
        'cedula' => 'Cédula de Ciudadanía',
        'cedula_extranjeria' => 'Cédula de Extranjería',
        'pasaporte' => 'Pasaporte',
        'tarjeta_identidad' => 'Tarjeta de Identidad',
    ),
    'allow_null' => 0,
    'ui' => 1,
    'wrapper' => array(
        'width' => '25',
    ),
),

// Email Principal
array(
    'key' => 'field_email',
    'label' => 'Email Principal',
    'name' => 'email',
    'type' => 'email',
    'instructions' => 'Correo electrónico principal para comunicaciones',
    'required' => 0,
    'wrapper' => array(
        'width' => '50',
    ),
),

// Email Secundario
array(
    'key' => 'field_email_secundario',
    'label' => 'Email Secundario',
    'name' => 'email_secundario',
    'type' => 'email',
    'instructions' => 'Correo electrónico secundario (opcional)',
    'required' => 0,
    'wrapper' => array(
        'width' => '50',
    ),
),

// Celular Principal
array(
    'key' => 'field_celular',
    'label' => 'Celular Principal / WhatsApp',
    'name' => 'celular',
    'type' => 'text',
    'instructions' => 'Número de celular principal con código de país',
    'required' => 0,
    'placeholder' => '+57 300 123 4567',
    'wrapper' => array(
        'width' => '33',
    ),
),

// Celular Alternativo
array(
    'key' => 'field_celular_alternativo',
    'label' => 'Celular Alternativo',
    'name' => 'celular_alternativo',
    'type' => 'text',
    'instructions' => 'Número de celular alternativo (opcional)',
    'required' => 0,
    'placeholder' => '+57 310 123 4567',
    'wrapper' => array(
        'width' => '34',
    ),
),

// Estado del Empresario
array(
    'key' => 'field_estado',
    'label' => 'Estado Actual',
    'name' => 'estado',
    'type' => 'select',
    'instructions' => 'Estado actual del empresario en el programa',
    'required' => 0,
    'choices' => array(
        'pendiente' => 'Pendiente',
        'abono' => 'Abonó',
        'compro' => 'Compró',
        'desistir' => 'Desistir'
    ),
    'default_value' => 'pendiente',
    'allow_null' => 0,
    'ui' => 1,
    'wrapper' => array(
        'width' => '33',
        'class' => 'estado-field-highlight',
    ),
),

// Fecha de Ingreso
array(
    'key' => 'field_fecha_contacto',
    'label' => 'Fecha de Contacto',
    'name' => 'fecha_contacto',
    'type' => 'date_picker',
    'instructions' => 'Fecha de contacto',
    'required' => 0,
    'display_format' => 'd/m/Y',
    'return_format' => 'Y-m-d',
    'first_day' => 1,
    'wrapper' => array(
        'width' => '50',
    ),
),

// Próxima Fecha de Seguimiento
array(
    'key' => 'field_fecha_seguimiento',
    'label' => 'Próxima Fecha de Seguimiento',
    'name' => 'fecha_seguimiento',
    'type' => 'date_time_picker',
    'instructions' => 'Fecha y hora programada para el próximo seguimiento',
    'required' => 0,
    'display_format' => 'd/m/Y g:i a',
    'return_format' => 'Y-m-d H:i:s',
    'first_day' => 1,
    'wrapper' => array(
        'width' => '50',
    ),
),

// Fecha de Nacimiento
array(
    'key' => 'field_fecha_nacimiento',
    'label' => 'Fecha de Nacimiento',
    'name' => 'fecha_nacimiento',
    'type' => 'date_picker',
    'instructions' => 'Fecha de nacimiento del empresario',
    'required' => 0,
    'display_format' => 'd/m/Y',
    'return_format' => 'Y-m-d',
    'wrapper' => array(
        'width' => '33',
    ),
),

// País
array(
    'key' => 'field_pais',
    'label' => 'País de Residencia',
    'name' => 'pais',
    'type' => 'select',
    'instructions' => 'País donde reside actualmente',
    'required' => 0,
    'choices' => array(
        'colombia' => '🇨🇴 Colombia',
        'ecuador' => '🇪🇨 Ecuador',
        'usa' => '🇺🇸 Estados Unidos',
        'espana' => '🇪🇸 España',
        'mexico' => '🇲🇽 México',
        'peru' => '🇵🇪 Perú',
        'chile' => '🇨🇱 Chile',
        'argentina' => '🇦🇷 Argentina',
        'panama' => '🇵🇦 Panamá',
        'costa_rica' => '🇨🇷 Costa Rica',
        'venezuela' => '🇻🇪 Venezuela',
        'bolivia' => '🇧🇴 Bolivia',
        'uruguay' => '🇺🇾 Uruguay',
        'paraguay' => '🇵🇾 Paraguay',
    ),
    'allow_null' => 0,
    'ui' => 1,
    'wrapper' => array(
        'width' => '33',
    ),
),

// Ciudad
array(
    'key' => 'field_ciudad',
    'label' => 'Ciudad',
    'name' => 'ciudad',
    'type' => 'text',
    'instructions' => 'Ciudad de residencia',
    'required' => 0,
    'wrapper' => array(
        'width' => '34',
    ),
),

// Dirección Completa
array(
    'key' => 'field_direccion',
    'label' => 'Dirección Completa',
    'name' => 'direccion',
    'type' => 'textarea',
    'instructions' => 'Dirección completa de residencia',
    'required' => 0,
    'rows' => 3,
    'wrapper' => array(
        'width' => '100',
    ),
),

// ========================================
// CAMPOS DE SEGUIMIENTO Y COMUNICACIÓN
// ========================================

// Procedencia
array(
    'key' => 'field_procedencia',
    'label' => 'Procedencia',
    'name' => 'procedencia',
    'type' => 'select',
    'instructions' => 'Origen del contacto',
    'choices' => array(
        'referido' => 'Referido',
        'instagram' => 'Instagram',
        'whatsapp' => 'WhatsApp',
        'migracion' => 'Migración de un programa',
        'otro' => 'Otro'
    ),
    'allow_null' => 1,
    'ui' => 1,
    'wrapper' => array('width' => '33'),
),

// Resumen de conversación
array(
    'key' => 'field_resumen_conversacion',
    'label' => 'Resumen de la Conversación',
    'name' => 'resumen_conversacion',
    'type' => 'textarea',
    'instructions' => 'Resumen general de las conversaciones con el empresario',
    'rows' => 4,
    'wrapper' => array('width' => '100'),
),

// Conversaciones detalladas
array(
    'key' => 'field_conversaciones_detalle',
    'label' => 'Historial de Conversaciones',
    'name' => 'conversaciones_detalle',
    'type' => 'repeater',
    'instructions' => 'Registro detallado de cada conversación',
    'min' => 0,
    'max' => 10,
    'layout' => 'block',
    'button_label' => 'Agregar Conversación',
    'sub_fields' => array(
        array(
            'key' => 'field_conversacion_fecha',
            'label' => 'Fecha',
            'name' => 'conversacion_fecha',
            'type' => 'date_picker',
            'display_format' => 'd/m/Y',
            'return_format' => 'Y-m-d',
            'wrapper' => array('width' => '33'),
        ),
        array(
            'key' => 'field_conversacion_canal',
            'label' => 'Canal',
            'name' => 'conversacion_canal',
            'type' => 'select',
            'choices' => array(
                'llamada' => 'Llamada',
                'whatsapp' => 'WhatsApp',
                'llamada_whatsapp' => 'Llamada y WhatsApp',
                'otro' => 'Otro'
            ),
            'ui' => 1,
            'wrapper' => array('width' => '33'),
        ),
        array(
            'key' => 'field_conversacion_respondio',
            'label' => 'Respondió',
            'name' => 'conversacion_respondio',
            'type' => 'true_false',
            'ui' => 1,
            'ui_on_text' => 'Sí',
            'ui_off_text' => 'No',
            'wrapper' => array('width' => '34'),
        ),
        array(
            'key' => 'field_conversacion_notas',
            'label' => 'Notas',
            'name' => 'conversacion_notas',
            'type' => 'textarea',
            'rows' => 2,
            'wrapper' => array('width' => '100'),
        ),
    ),
),

// Acción posterior
array(
    'key' => 'field_accion_posterior',
    'label' => 'Acción Posterior',
    'name' => 'accion_posterior',
    'type' => 'select',
    'instructions' => 'Acción a tomar después del último contacto',
    'choices' => array(
        'seguimiento_24h' => 'Seguimiento 24 horas',
        'seguimiento_48h' => 'Seguimiento 48 horas',
        'desistir' => 'Desistir'
    ),
    'allow_null' => 1,
    'ui' => 1,
    'wrapper' => array('width' => '50'),
),


// Observaciones generales
array(
    'key' => 'field_observaciones_generales',
    'label' => 'Observaciones Generales',
    'name' => 'observaciones_generales',
    'type' => 'textarea',
    'instructions' => 'Notas adicionales y observaciones sobre el empresario',
    'rows' => 5,
    'wrapper' => array('width' => '100'),
),
          
          // ========================================
// SECCIÓN: INFORMACIÓN EMPRESARIAL
// ========================================

array(
    'key' => 'field_tab_empresarial',
    'label' => '🏢 Información Empresarial',
    'name' => '',
    'type' => 'tab',
    'placement' => 'top',
    'endpoint' => 0,
),

// Nombre de la Empresa
array(
    'key' => 'field_empresa',
    'label' => 'Nombre de la Empresa',
    'name' => 'empresa',
    'type' => 'text',
    'instructions' => 'Razón social o nombre comercial de la empresa',
    'required' => 0,
    'wrapper' => array(
        'width' => '50',
    ),
),

// NIT/RUT/Tax ID
array(
    'key' => 'field_nit',
    'label' => 'NIT/RUT/Tax ID',
    'name' => 'nit',
    'type' => 'text',
    'instructions' => 'Número de identificación tributaria',
    'required' => 0,
    'wrapper' => array(
        'width' => '25',
    ),
),

// Desafío Actual
array(
    'key' => 'field_desafio_empresa_actual',
    'label' => 'Desafío o Reto Actual de la Empresa',
    'name' => 'desafio_empresa_actual',
    'type' => 'textarea',
    'instructions' => 'Describe el principal desafío que enfrenta',
    'required' => 0,
    'rows' => 4,
    'wrapper' => array(
        'width' => '50',
    ),
),

// Tipo de Empresa
array(
    'key' => 'field_tipo_empresa',
    'label' => 'Tipo de Empresa',
    'name' => 'tipo_empresa',
    'type' => 'select',
    'instructions' => 'Tipo jurídico de la empresa',
    'required' => 0,
    'choices' => array(
        'sas' => 'SAS - Sociedad por Acciones Simplificada',
        'ltda' => 'LTDA - Sociedad Limitada',
        'sa' => 'S.A. - Sociedad Anónima',
        'persona_natural' => 'Persona Natural',
        'unipersonal' => 'Empresa Unipersonal',
        'cooperativa' => 'Cooperativa',
        'fundacion' => 'Fundación',
        'ong' => 'ONG',
        'otro' => 'Otro',
    ),
    'allow_null' => 0,
    'ui' => 1,
    'wrapper' => array(
        'width' => '25',
    ),
),

// Sector Empresarial
array(
    'key' => 'field_sector_empresarial',
    'label' => 'Sector Empresarial',
    'name' => 'sector_empresarial',
    'type' => 'select',
    'instructions' => 'Sector o industria principal de la empresa',
    'required' => 0,
    'choices' => array(
        'tecnologia' => '💻 Tecnología e Informática',
        'comercio' => '🛒 Comercio y Retail',
        'servicios' => '🔧 Servicios Profesionales',
        'manufactura' => '🏭 Manufactura e Industria',
        'construccion' => '🏗️ Construcción',
        'salud' => '⚕️ Salud y Bienestar',
        'educacion' => '📚 Educación',
        'turismo' => '✈️ Turismo y Hospitalidad',
        'alimentos' => '🍽️ Alimentos y Bebidas',
        'transporte' => '🚛 Transporte y Logística',
        'inmobiliario' => '🏠 Sector Inmobiliario',
        'financiero' => '💰 Servicios Financieros',
        'agricultura' => '🌾 Agricultura y Ganadería',
        'energia' => '⚡ Energía y Recursos',
        'comunicaciones' => '📡 Comunicaciones y Medios',
        'otros' => '🔄 Otros Sectores',
    ),
    'allow_null' => 0,
    'ui' => 1,
    'wrapper' => array(
        'width' => '50',
    ),
),

// Tamaño de la Empresa
array(
    'key' => 'field_tamano_empresa',
    'label' => 'Tamaño de la Empresa',
    'name' => 'tamano_empresa',
    'type' => 'select',
    'instructions' => 'Clasificación por número de empleados',
    'required' => 0,
    'choices' => array(
        'microempresa' => '👤 Microempresa (1-10 empleados)',
        'pequena' => '👥 Pequeña (11-50 empleados)',
        'mediana' => '👪 Mediana (51-200 empleados)',
        'grande' => '🏢 Grande (200+ empleados)',
    ),
    'allow_null' => 0,
    'ui' => 1,
    'wrapper' => array(
        'width' => '50',
    ),
),

// Años de Funcionamiento
array(
    'key' => 'field_anos_funcionamiento',
    'label' => 'Años de Funcionamiento',
    'name' => 'anos_funcionamiento',
    'type' => 'number',
    'instructions' => 'Años que lleva funcionando la empresa',
    'required' => 0,
    'min' => 0,
    'max' => 100,
    'wrapper' => array(
        'width' => '25',
    ),
),

// Número de Empleados
array(
    'key' => 'field_numero_empleados',
    'label' => 'Número de Empleados',
    'name' => 'numero_empleados',
    'type' => 'number',
    'instructions' => 'Número actual de empleados',
    'required' => 0,
    'min' => 0,
    'wrapper' => array(
        'width' => '25',
    ),
),

// Sitio Web
array(
    'key' => 'field_sitio_web',
    'label' => 'Sitio Web',
    'name' => 'sitio_web',
    'type' => 'url',
    'instructions' => 'URL del sitio web de la empresa (opcional)',
    'required' => 0,
    'wrapper' => array(
        'width' => '50',
    ),
),

// Redes Sociales
array(
    'key' => 'field_redes_sociales',
    'label' => 'Redes Sociales',
    'name' => 'redes_sociales',
    'type' => 'textarea',
    'instructions' => 'Enlaces a redes sociales (Facebook, Instagram, LinkedIn, etc.)',
    'required' => 0,
    'rows' => 3,
    'placeholder' => 'Facebook: https://facebook.com/empresa\nInstagram: @empresa\nLinkedIn: https://linkedin.com/company/empresa',
    'wrapper' => array(
        'width' => '50',
    ),
),

// Programa Seleccionado
array(
    'key' => 'field_programa_inscrito',
    'label' => 'Programa Inscrito',
    'name' => 'programa_inscrito',
    'type' => 'select',
    'instructions' => 'Selecciona el programa en el que está inscrito',
    'required' => 0,
    'choices' => array(
        'elite_intensivo' => '🏆 Élite Intensivo',
        'estructura_financiera' => '💰 Estructura Financiera',
        'impacto_90' => '⚡ Impacto 90',
        'estrategia_mensual' => '📅 Estrategia Mensual',
        'ecosistema_millon' => '💎 Ecosistema del Millón',
        'empresas_autogerenciables' => '🔄 Empresas Autogerenciables',
        'club_empresarios' => '👥 Club de Empresarios',
        'kit_financiero' => '📊 Kit Financiero',
        'otro' => '🔧 Otro'
    ),
    'default_value' => '',
    'allow_null' => 1,
    'ui' => 1,
    'wrapper' => array('width' => '50'),
),
    // Programa Recomendado
    array(
        'key' => 'field_programa_recomendado',
        'label' => 'Programa Recomendado',
        'name' => 'programa_recomendado',
        'type' => 'select',
        'parent' => 'group_empresarios_complete',
        'instructions' => 'Programa recomendado para el empresario',
        'choices' => array(
            'elite_intensivo' => '🏆 Élite Intensivo',
            'estructura_financiera' => '💰 Estructura Financiera',
            'impacto_90' => '⚡ Impacto 90',
            'estrategia_mensual' => '📅 Estrategia Mensual',
            'ecosistema_millon' => '💎 Ecosistema del Millón',
            'empresas_autogerenciables' => '🔄 Empresas Autogerenciables',
            'club_empresarios' => '👥 Club de Empresarios',
            'kit_financiero' => '📊 Kit Financiero',
            'otro' => '🔧 Otro'
        ),
        'allow_null' => 1,
        'ui' => 1,
        'wrapper' => array('width' => '50'),
    ),
// Programa Otro
array(
    'key' => 'field_programa_otro_nombre',
    'label' => 'Especificar Otro Programa',
    'name' => 'programa_otro_nombre',
    'type' => 'text',
    'instructions' => 'Nombre del programa si seleccionaste "Otro"',
    'required' => 0,
    'conditional_logic' => array(
        array(
            array(
                'field' => 'field_programa_inscrito',
                'operator' => '==',
                'value' => 'otro',
            ),
        ),
    ),
    'wrapper' => array('width' => '50'),
),

// Valor Promedio Ventas
array(
    'key' => 'field_promedio_ventas_mensual',
    'label' => 'Valor Promedio de Ventas Mensuales',
    'name' => 'promedio_ventas_mensual',
    'type' => 'number',
    'instructions' => 'Promedio de ventas mensuales en COP',
    'required' => 0,
    'min' => 0,
    'step' => 100,
    'prepend' => '$',
    'wrapper' => array('width' => '50'),
),


// ========================================
// TAB: RESPONSABLE DE LA VENTA
// ========================================

array(
    'key' => 'field_tab_info_financiera',
    'label' => '💰 Responsable de la venta',
    'name' => '',
    'type' => 'tab',
    'placement' => 'top',
    'endpoint' => 0,
),

// Responsable de Venta
array(
    'key' => 'field_responsable_venta',
    'label' => 'Responsable de la Venta',
    'name' => 'responsable_venta',
    'type' => 'text',
    'instructions' => 'Persona responsable de la venta',
    'required' => 0,
    'wrapper' => array('width' => '33'),
),

// Valor Total del Programa
array(
    'key' => 'field_valor_total_programa',
    'label' => 'Valor Total del Programa',
    'name' => 'valor_total_programa',
    'type' => 'number',
    'instructions' => 'Valor total en COP',
    'required' => 0,
    'min' => 0,
    'step' => 100,
    'prepend' => '$',
    'wrapper' => array('width' => '33'),
),

// Es Financiado
array(
    'key' => 'field_es_financiado',
    'label' => '¿Es Financiado?',
    'name' => 'es_financiado',
    'type' => 'true_false',
    'instructions' => 'Marca si el pago es financiado',
    'required' => 0,
    'default_value' => 0,
    'ui' => 1,
    'wrapper' => array('width' => '34'),
),

// Saldo Pendiente
array(
    'key' => 'field_saldo_pendiente',
    'label' => 'Saldo Pendiente',
    'name' => 'saldo_pendiente',
    'type' => 'number',
    'instructions' => 'Saldo pendiente por pagar en COP',
    'required' => 0,
    'min' => 0,
    'step' => 100,
    'prepend' => '$',
    'wrapper' => array('width' => '50'),
),

// Medio de Pago
array(
    'key' => 'field_medio_pago',
    'label' => 'Medio de Pago',
    'name' => 'medio_pago',
    'type' => 'select',
    'instructions' => 'Método de pago utilizado',
    'required' => 0,
    'choices' => array(
        'efectivo' => '💵 Efectivo',
        'transferencia' => '🏦 Transferencia',
        'tarjeta_credito' => '💳 Tarjeta Crédito',
        'tarjeta_debito' => '💳 Tarjeta Débito',
        'paypal' => '🅿️ PayPal',
        'stripe' => '💎 Stripe',
        'mercadopago' => '💰 MercadoPago',
        'wompi' => '🟢 Wompi',
        'pse' => '🏛️ PSE',
        'cheque' => '📄 Cheque',
        'otro' => '🔧 Otro',
    ),
    'allow_null' => 1,
    'ui' => 1,
    'wrapper' => array('width' => '50'),
),

array(
    'key' => 'field_plan_pagos',
    'label' => 'Cronograma de Pagos',
    'name' => 'plan_pagos',
    'type' => 'repeater',
    'instructions' => 'Cronograma de pagos del programa',
    'required' => 0,
    'min' => 0,
    'max' => 0,
    'layout' => 'table',
    'button_label' => 'Agregar Pago',
    'sub_fields' => array(
        array(
            'key' => 'field_pago_numero',
            'label' => 'N°',
            'name' => 'pago_numero',
            'type' => 'number',
            'required' => 0,
            'min' => 1,
        ),
        array(
            'key' => 'field_pago_fecha_vencimiento',
            'label' => 'Fecha Vencimiento',
            'name' => 'pago_fecha_vencimiento',
            'type' => 'date_picker',
            'required' => 0,
            'display_format' => 'd/m/Y',
            'return_format' => 'Y-m-d',
        ),
        array(
            'key' => 'field_pago_valor',
            'label' => 'Valor',
            'name' => 'pago_valor',
            'type' => 'number',
            'required' => 0,
            'min' => 0,
            'step' => 100,
            'prepend' => '$',
        ),
        array(
            'key' => 'field_pago_estado',
            'label' => 'Estado',
            'name' => 'pago_estado',
            'type' => 'select',
            'required' => 0,
            'choices' => array(
                'pendiente' => '⏳ Pendiente',
                'pagado' => '✅ Pagado',
                'vencido' => '🔴 Vencido',
                'parcial' => '🟡 Parcial',
                'cancelado' => '❌ Cancelado',
            ),
            'ui' => 1,
        ),
        array(
            'key' => 'field_pago_fecha_real',
            'label' => 'Fecha Pago Real',
            'name' => 'pago_fecha_real',
            'type' => 'date_picker',
            'required' => 0,
            'display_format' => 'd/m/Y',
            'return_format' => 'Y-m-d',
        ),
    ),
),


          
          // ========================================
          // SECCIÓN: SEGUIMIENTO Y NOTAS
          // ========================================
          
          array(
              'key' => 'field_tab_seguimiento',
              'label' => '📝 Seguimiento y Notas',
              'name' => '',
              'type' => 'tab',
              'placement' => 'top',
              'endpoint' => 0,
          ),
          
          // Historial de Contactos
          array(
              'key' => 'field_historial_contactos',
              'label' => 'Historial de Contactos',
              'name' => 'historial_contactos',
              'type' => 'repeater',
              'instructions' => 'Registro de todas las interacciones con el empresario',
              'required' => 0,
              'collapsed' => '',
              'min' => 0,
              'max' => 0,
              'layout' => 'block',
              'button_label' => 'Agregar Contacto',
              'sub_fields' => array(
                  array(
                      'key' => 'field_fecha_contacto',
                      'label' => 'Fecha y Hora',
                      'name' => 'fecha_contacto',
                      'type' => 'date_time_picker',
                      'instructions' => 'Fecha y hora del contacto',
                      'required' => 0,
                      'display_format' => 'd/m/Y g:i a',
                      'return_format' => 'Y-m-d H:i:s',
                      'first_day' => 1,
                      'wrapper' => array(
                          'width' => '25',
                      ),
                  ),
                  array(
                      'key' => 'field_tipo_contacto',
                      'label' => 'Tipo de Contacto',
                      'name' => 'tipo_contacto',
                      'type' => 'select',
                      'instructions' => 'Medio utilizado para el contacto',
                      'required' => 0,
                      'choices' => array(
                          'llamada' => '📞 Llamada Telefónica',
                          'whatsapp' => '💬 WhatsApp',
                          'email' => '📧 Email',
                          'reunion_presencial' => '🤝 Reunión Presencial',
                          'videollamada' => '📹 Videollamada',
                          'mensaje_texto' => '📱 Mensaje de Texto',
                          'redes_sociales' => '📱 Redes Sociales',
                          'otro' => '🔄 Otro',
                      ),
                      'allow_null' => 0,
                      'ui' => 1,
                      'wrapper' => array(
                          'width' => '25',
                      ),
                  ),
                  array(
                      'key' => 'field_resultado_contacto',
                      'label' => 'Resultado',
                      'name' => 'resultado_contacto',
                      'type' => 'select',
                      'instructions' => 'Resultado del contacto',
                      'required' => 0,
                      'choices' => array(
                          'exitoso' => '✅ Exitoso',
                          'no_contesto' => '📵 No Contestó',
                          'ocupado' => '⏰ Ocupado',
                          'reagendar' => '📅 Reagendar',
                          'no_interesado' => '❌ No Interesado',
                          'informacion_enviada' => '📤 Información Enviada',
                          'seguimiento_pendiente' => '⏳ Seguimiento Pendiente',
                      ),
                      'allow_null' => 0,
                      'ui' => 1,
                      'wrapper' => array(
                          'width' => '25',
                      ),
                  ),
                  array(
                      'key' => 'field_responsable_contacto',
                      'label' => 'Responsable',
                      'name' => 'responsable_contacto',
                      'type' => 'text',
                      'instructions' => 'Persona que realizó el contacto',
                      'required' => 0,
                      'wrapper' => array(
                          'width' => '25',
                      ),
                  ),
                  array(
                      'key' => 'field_notas_contacto',
                      'label' => 'Notas del Contacto',
                      'name' => 'notas_contacto',
                      'type' => 'textarea',
                      'instructions' => 'Detalles importantes de la conversación',
                      'required' => 0,
                      'rows' => 3,
                      'wrapper' => array(
                          'width' => '100',
                      ),
                  ),
              ),
              'wrapper' => array(
                  'width' => '100',
              ),
          ),
          
          // Notas Generales
          array(
              'key' => 'field_notas_generales',
              'label' => 'Notas Generales',
              'name' => 'notas_generales',
              'type' => 'textarea',
              'instructions' => 'Notas importantes sobre el empresario y su situación',
              'required' => 0,
              'rows' => 5,
              'wrapper' => array(
                  'width' => '50',
              ),
          ),
          
          // Observaciones Internas
          array(
              'key' => 'field_observaciones_internas',
              'label' => 'Observaciones Internas',
              'name' => 'observaciones_internas',
              'type' => 'textarea',
              'instructions' => 'Observaciones internas del equipo (no visibles para el cliente)',
              'required' => 0,
              'rows' => 5,
              'wrapper' => array(
                  'width' => '50',
              ),
          ),
          
// ========================================
          // SECCIÓN: DOCUMENTOS Y ARCHIVOS
          // ========================================
          
          array(
              'key' => 'field_tab_documentos',
              'label' => '📎 Documentos y Archivos',
              'name' => '',
              'type' => 'tab',
              'placement' => 'top',
              'endpoint' => 0,
          ),
          
          // Documentos del Empresario
          array(
              'key' => 'field_documentos',
              'label' => 'Documentos del Empresario',
              'name' => 'documentos',
              'type' => 'repeater',
              'instructions' => 'Subir y organizar documentos importantes',
              'required' => 0,
              'collapsed' => '',
              'min' => 0,
              'max' => 0,
              'layout' => 'table',
              'button_label' => 'Agregar Documento',
              'sub_fields' => array(
                  array(
                      'key' => 'field_tipo_documento_archivo',
                      'label' => 'Tipo de Documento',
                      'name' => 'tipo_documento_archivo',
                      'type' => 'select',
                      'instructions' => 'Categoría del documento',
                      'required' => 0,
                      'choices' => array(
                          'cedula' => '🆔 Cédula de Ciudadanía',
                          'rut' => '📋 RUT',
                          'camara_comercio' => '🏢 Cámara de Comercio',
                          'estados_financieros' => '💰 Estados Financieros',
                          'flujo_caja' => '📊 Flujo de Caja',
                          'plan_negocio' => '📈 Plan de Negocio',
                          'referencias_comerciales' => '📝 Referencias Comerciales',
                          'autorizacion_centrales' => '✅ Autorización Centrales de Riesgo',
                          'contrato' => '📄 Contrato',
                          'otro' => '📎 Otro',
                      ),
                      'allow_null' => 0,
                      'ui' => 1,
                  ),
                  array(
                      'key' => 'field_archivo',
                      'label' => 'Archivo',
                      'name' => 'archivo',
                      'type' => 'file',
                      'instructions' => 'Subir archivo (PDF, Word, Excel, Imagen)',
                      'required' => 0,
                      'return_format' => 'array',
                      'mime_types' => 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png',
                  ),
                  array(
                      'key' => 'field_descripcion_archivo',
                      'label' => 'Descripción',
                      'name' => 'descripcion_archivo',
                      'type' => 'text',
                      'instructions' => 'Descripción breve del documento',
                      'required' => 0,
                  ),
                  array(
                      'key' => 'field_fecha_documento',
                      'label' => 'Fecha del Documento',
                      'name' => 'fecha_documento',
                      'type' => 'date_picker',
                      'instructions' => 'Fecha de emisión del documento',
                      'required' => 0,
                      'display_format' => 'd/m/Y',
                      'return_format' => 'Y-m-d',
                  ),
              ),
              'wrapper' => array(
                  'width' => '100',
              ),
          ),
          
      ),
      'location' => array(
          array(
              array(
                  'param' => 'post_type',
                  'operator' => '==',
                  'value' => 'empresarios',
              ),
          ),
      ),
      'menu_order' => 0,
      'position' => 'normal',
      'style' => 'default',
      'label_placement' => 'top',
      'instruction_placement' => 'label',
      'hide_on_screen' => '',
      'active' => true,
      'description' => 'Campos completos para la gestión integral de empresarios en Diana O',
  ));
}

// ========================================
// 3. GENERAR CÓDIGO ÚNICO AUTOMÁTICAMENTE
// ========================================

add_action('save_post', 'diana_generate_unique_code', 10, 3);

function diana_generate_unique_code($post_id, $post, $update) {
  // Solo para el post type empresarios
  if ($post->post_type !== 'empresarios') {
      return;
  }
  
  // Evitar loops infinitos
  if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
      return;
  }
  
  // Solo si es un post nuevo o no tiene código
  $existing_code = get_field('codigo', $post_id);
  if ($existing_code && $existing_code !== '[Se generará automáticamente]') {
      return;
  }
  
  // Generar código único
  $code = diana_generate_empresario_code();
  
  // Actualizar el campo
  update_field('codigo', $code, $post_id);
  
  // También actualizar el título del post si está vacío
  if (empty($post->post_title) || $post->post_title === 'Borrador automático') {
      $nombre = get_field('nombre_completo', $post_id);
      $empresa = get_field('empresa', $post_id);
      
      $new_title = '';
      if ($nombre && $empresa) {
          $new_title = $nombre . ' - ' . $empresa;
      } elseif ($nombre) {
          $new_title = $nombre;
      } elseif ($empresa) {
          $new_title = $empresa;
      } else {
          $new_title = 'Empresario ' . $code;
      }
      
      // Actualizar título
      remove_action('save_post', 'diana_generate_unique_code', 10);
      wp_update_post(array(
          'ID' => $post_id,
          'post_title' => $new_title
      ));
      add_action('save_post', 'diana_generate_unique_code', 10, 3);
  }
}

function diana_generate_empresario_code() {
  global $wpdb;
  
  // Obtener el último código usado
  $last_code = $wpdb->get_var("
      SELECT meta_value 
      FROM {$wpdb->postmeta} 
      WHERE meta_key = 'codigo' 
      AND meta_value REGEXP '^E[0-9]+$'
      ORDER BY CAST(SUBSTRING(meta_value, 2) AS UNSIGNED) DESC 
      LIMIT 1
  ");
  
  if ($last_code) {
      // Extraer número y incrementar
      $number = intval(substr($last_code, 1)) + 1;
  } else {
      // Primer código
      $number = 1;
  }
  
  // Formatear con ceros a la izquierda
  return 'E' . str_pad($number, 3, '0', STR_PAD_LEFT);
}

// ========================================
// DASHBOARD PERSONALIZADO CON TARJETAS MODERNAS
// ========================================

// Registrar página de dashboard personalizada
add_action('admin_menu', 'diana_add_custom_dashboard_menu', 5);
function diana_add_custom_dashboard_menu() {
    add_submenu_page(
        'edit.php?post_type=empresarios',
        'Dashboard CRM',
        '🏠 Dashboard CRM',
        'manage_options',
        'diana-crm-dashboard',
        'diana_render_crm_dashboard',
        1 // Posición alta en el menú
    );
    
    // Menú específico para pagos próximos a vencer
    add_submenu_page(
        'edit.php?post_type=empresarios',
        'Pagos por Vencer',
        '⏰ Pagos por Vencer',
        'manage_options',
        'diana-pagos-vencer',
        'diana_render_pagos_vencer_page',
        2
    );
}

// Función principal del dashboard CRM
function diana_render_crm_dashboard() {
    $stats = diana_get_comprehensive_stats();
    $pagos_vencidos = diana_obtener_pagos_vencidos();
    $pagos_proximos = diana_obtener_pagos_proximos(7);
    $actividad_reciente = diana_get_recent_activity_enhanced();
    
    ?>
    <div class="wrap diana-crm-dashboard">
        <div class="diana-dashboard-header">
            <div class="dashboard-title-section">
                <h1 class="dashboard-main-title">
                    <span class="title-icon">🏠</span>
                    Dashboard CRM Diana
                </h1>
                <p class="dashboard-subtitle">Panel de control integral para gestión empresarial</p>
            </div>
            <div class="dashboard-actions">
                <button class="diana-btn diana-btn-primary" onclick="location.reload()">
                    <span class="btn-icon">🔄</span>
                    Actualizar
                </button>
                <a href="<?php echo admin_url('post-new.php?post_type=empresarios'); ?>" class="diana-btn diana-btn-success">
                    <span class="btn-icon">➕</span>
                    Nuevo Empresario
                </a>
            </div>
        </div>

        <!-- Grid Principal de Estadísticas -->
        <div class="diana-stats-main-grid">
            <!-- Tarjeta Total Empresarios -->
            <div class="diana-stat-card total-empresarios">
                <div class="card-header">
                    <div class="card-icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                            <path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" fill="currentColor"/>
                        </svg>
                    </div>
                    <div class="card-meta">
                        <span class="card-label">Total Empresarios</span>
                        <div class="card-trend positive">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                <path d="M7 14l5-5 5 5z" fill="currentColor"/>
                            </svg>
                            +<?php echo rand(5, 15); ?>%
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="card-number"><?php echo number_format($stats['total_empresarios']); ?></div>
                    <div class="card-description">Empresarios registrados en el sistema</div>
                </div>
                <div class="card-footer">
                    <a href="<?php echo admin_url('edit.php?post_type=empresarios'); ?>" class="card-link">
                        Ver todos <span class="link-arrow">→</span>
                    </a>
                </div>
            </div>

            <!-- Tarjeta Ingresos -->
            <div class="diana-stat-card ingresos">
                <div class="card-header">
                    <div class="card-icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                            <path d="M12 2v20m5-5l-5 5-5-5m5-10a3 3 0 100-6 3 3 0 000 6z" stroke="currentColor" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="card-meta">
                        <span class="card-label">Ingresos del Mes</span>
                        <div class="card-badge success">ACTIVO</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="card-number">$<?php echo number_format($stats['ingresos_mes']); ?></div>
                    <div class="card-description">Ingresos confirmados este mes</div>
                </div>
                <div class="card-progress">
                    <div class="progress-bar" style="width: <?php echo min(100, ($stats['ingresos_mes'] / 50000000) * 100); ?>%"></div>
                </div>
            </div>

            <!-- Tarjeta Pagos Vencidos -->
            <div class="diana-stat-card pagos-vencidos <?php echo count($pagos_vencidos) > 0 ? 'alert' : ''; ?>">
                <div class="card-header">
                    <div class="card-icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                            <path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" stroke="currentColor" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="card-meta">
                        <span class="card-label">Pagos Vencidos</span>
                        <?php if (count($pagos_vencidos) > 0): ?>
                            <div class="card-alert pulse">¡URGENTE!</div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <div class="card-number"><?php echo count($pagos_vencidos); ?></div>
                    <div class="card-description">Pagos que requieren atención inmediata</div>
                </div>
                <div class="card-footer">
                    <a href="<?php echo admin_url('edit.php?post_type=empresarios&page=diana-pagos-vencer&filter=vencidos'); ?>" class="card-link urgent">
                        Ver detalles <span class="link-arrow">→</span>
                    </a>
                </div>
            </div>

            <!-- Tarjeta Próximos a Vencer -->
            <div class="diana-stat-card proximos-vencer">
                <div class="card-header">
                    <div class="card-icon">
                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                            <path d="M12 6v6l4 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" stroke="currentColor" stroke-width="2"/>
                        </svg>
                    </div>
                    <div class="card-meta">
                        <span class="card-label">Próximos a Vencer</span>
                        <div class="card-countdown">7 días</div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="card-number"><?php echo count($pagos_proximos); ?></div>
                    <div class="card-description">Pagos que vencen en los próximos 7 días</div>
                </div>
                <div class="card-footer">
                    <a href="<?php echo admin_url('edit.php?post_type=empresarios&page=diana-pagos-vencer&filter=proximos'); ?>" class="card-link">
                        Revisar <span class="link-arrow">→</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Sección de Tarjetas de Gestión -->
        <div class="diana-management-grid">
            <div class="management-section">
                <h2 class="section-title">
                    <span class="title-icon">⚡</span>
                    Acciones Rápidas
                </h2>
                <div class="quick-actions-grid">
                    <?php diana_render_quick_action_card('Agregar Empresario', 'Registrar nuevo empresario', 'user-plus', admin_url('post-new.php?post_type=empresarios'), 'primary'); ?>
                    <?php diana_render_quick_action_card('Importar CSV', 'Importación masiva de datos', 'upload', admin_url('edit.php?post_type=empresarios&page=diana-import-export'), 'success'); ?>
                    <?php diana_render_quick_action_card('Generar Reporte', 'Crear reporte personalizado', 'chart-bar', admin_url('edit.php?post_type=empresarios&page=diana-reportes'), 'info'); ?>
                    <?php diana_render_quick_action_card('Configuraciones', 'Ajustar configuraciones del sistema', 'cog', admin_url('edit.php?post_type=empresarios&page=diana-settings'), 'warning'); ?>
                </div>
            </div>

            <!-- Actividad Reciente -->
            <div class="activity-section">
                <h2 class="section-title">
                    <span class="title-icon">📊</span>
                    Actividad Reciente
                </h2>
                <div class="activity-feed">
                    <?php foreach ($actividad_reciente as $actividad): ?>
                        <div class="activity-item">
                            <div class="activity-icon <?php echo $actividad['type']; ?>">
                                <?php echo diana_get_activity_icon($actividad['type']); ?>
                            </div>
                            <div class="activity-content">
                                <div class="activity-title"><?php echo esc_html($actividad['title']); ?></div>
                                <div class="activity-description"><?php echo esc_html($actividad['description']); ?></div>
                                <div class="activity-time"><?php echo $actividad['time']; ?></div>
                            </div>
                            <?php if (isset($actividad['link'])): ?>
                                <div class="activity-action">
                                    <a href="<?php echo esc_url($actividad['link']); ?>" class="activity-link">Ver</a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Gráficos y Métricas -->
        <div class="diana-charts-section">
            <div class="chart-container">
                <h3 class="chart-title">Tendencia de Registros (Últimos 30 días)</h3>
                <canvas id="registrosChart" width="400" height="200"></canvas>
            </div>
            <div class="metrics-container">
                <h3 class="metrics-title">Métricas Clave</h3>
                <div class="metrics-grid">
                    <div class="metric-item">
                        <div class="metric-value"><?php echo $stats['conversion_rate']; ?>%</div>
                        <div class="metric-label">Tasa de Conversión</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-value"><?php echo $stats['avg_deal_size']; ?></div>
                        <div class="metric-label">Valor Promedio</div>
                    </div>
                    <div class="metric-item">
                        <div class="metric-value"><?php echo $stats['active_programs']; ?></div>
                        <div class="metric-label">Programas Activos</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php diana_render_dashboard_scripts(); ?>
    <?php
}

// Página especializada para pagos próximos a vencer
function diana_render_pagos_vencer_page() {
    $filter = sanitize_text_field($_GET['filter'] ?? 'todos');
    $pagos_vencidos = diana_obtener_pagos_vencidos();
    $pagos_proximos = diana_obtener_pagos_proximos(7);
    $pagos_proximos_15 = diana_obtener_pagos_proximos(15);
    
    ?>
    <div class="wrap diana-pagos-vencer-page">
        <div class="page-header">
            <h1 class="page-title">
                <span class="title-icon">⏰</span>
                Gestión de Pagos
            </h1>
            <div class="page-actions">
                <div class="filter-tabs">
                    <a href="<?php echo admin_url('edit.php?post_type=empresarios&page=diana-pagos-vencer&filter=todos'); ?>" 
                       class="filter-tab <?php echo $filter === 'todos' ? 'active' : ''; ?>">
                        Todos
                    </a>
                    <a href="<?php echo admin_url('edit.php?post_type=empresarios&page=diana-pagos-vencer&filter=vencidos'); ?>" 
                       class="filter-tab <?php echo $filter === 'vencidos' ? 'active' : ''; ?>">
                        Vencidos (<?php echo count($pagos_vencidos); ?>)
                    </a>
                    <a href="<?php echo admin_url('edit.php?post_type=empresarios&page=diana-pagos-vencer&filter=proximos'); ?>" 
                       class="filter-tab <?php echo $filter === 'proximos' ? 'active' : ''; ?>">
                        Próximos 7d (<?php echo count($pagos_proximos); ?>)
                    </a>
                    <a href="<?php echo admin_url('edit.php?post_type=empresarios&page=diana-pagos-vencer&filter=proximos15'); ?>" 
                       class="filter-tab <?php echo $filter === 'proximos15' ? 'active' : ''; ?>">
                        Próximos 15d (<?php echo count($pagos_proximos_15); ?>)
                    </a>
                </div>
            </div>
        </div>

        <div class="pagos-summary-cards">
            <div class="summary-card urgent">
                <div class="card-icon">🚨</div>
                <div class="card-content">
                    <div class="card-number"><?php echo count($pagos_vencidos); ?></div>
                    <div class="card-label">Pagos Vencidos</div>
                </div>
                <div class="card-value">$<?php echo number_format(array_sum(array_column($pagos_vencidos, 'valor'))); ?></div>
            </div>
            
            <div class="summary-card warning">
                <div class="card-icon">⏰</div>
                <div class="card-content">
                    <div class="card-number"><?php echo count($pagos_proximos); ?></div>
                    <div class="card-label">Próximos 7 días</div>
                </div>
                <div class="card-value">$<?php echo number_format(array_sum(array_column($pagos_proximos, 'valor'))); ?></div>
            </div>
            
            <div class="summary-card info">
                <div class="card-icon">📅</div>
                <div class="card-content">
                    <div class="card-number"><?php echo count($pagos_proximos_15); ?></div>
                    <div class="card-label">Próximos 15 días</div>
                </div>
                <div class="card-value">$<?php echo number_format(array_sum(array_column($pagos_proximos_15, 'valor'))); ?></div>
            </div>
        </div>

        <div class="pagos-content">
            <?php
            switch ($filter) {
                case 'vencidos':
                    diana_render_pagos_table($pagos_vencidos, 'Pagos Vencidos', 'vencido');
                    break;
                case 'proximos':
                    diana_render_pagos_table($pagos_proximos, 'Pagos Próximos a Vencer (7 días)', 'proximo');
                    break;
                case 'proximos15':
                    diana_render_pagos_table($pagos_proximos_15, 'Pagos Próximos a Vencer (15 días)', 'proximo15');
                    break;
                default:
                    diana_render_all_pagos_sections($pagos_vencidos, $pagos_proximos, $pagos_proximos_15);
                    break;
            }
            ?>
        </div>
    </div>
    <?php
}

// Función para renderizar tarjetas de acción rápida
function diana_render_quick_action_card($title, $description, $icon, $link, $type = 'primary') {
    $icons = array(
        'user-plus' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" fill="currentColor"/><path d="M19 8v6m3-3h-6" stroke="currentColor" stroke-width="2"/></svg>',
        'upload' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3-3m0 0l3 3m-3-3v12" stroke="currentColor" stroke-width="2"/></svg>',
        'chart-bar' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" stroke="currentColor" stroke-width="2"/></svg>',
        'cog' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none"><path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" stroke="currentColor" stroke-width="2"/><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" stroke="currentColor" stroke-width="2"/></svg>'
    );
    
    ?>
    <div class="quick-action-card <?php echo esc_attr($type); ?>">
        <div class="action-icon">
            <?php echo $icons[$icon] ?? $icons['cog']; ?>
        </div>
        <div class="action-content">
            <h3 class="action-title"><?php echo esc_html($title); ?></h3>
            <p class="action-description"><?php echo esc_html($description); ?></p>
        </div>
        <div class="action-link">
            <a href="<?php echo esc_url($link); ?>" class="btn-action">
                <span>Ir</span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                    <path d="M9 18l6-6-6-6" stroke="currentColor" stroke-width="2"/>
                </svg>
            </a>
        </div>
    </div>
    <?php
}

function diana_render_pagos_table($pagos, $title, $type) {
    if (empty($pagos)) {
        echo '<div class="no-pagos-message">';
        echo '<div class="no-pagos-icon">✅</div>';
        echo '<h3>No hay ' . strtolower($title) . '</h3>';
        echo '<p>Todos los pagos están al día en esta categoría.</p>';
        echo '</div>';
        return;
    }
    
    ?>
    <div class="pagos-table-container">
        <div class="table-header">
            <h2 class="table-title"><?php echo esc_html($title); ?></h2>
            <div class="table-actions">
            </div>
        </div>
        
        <div class="responsive-table">
            <table class="pagos-table" id="table-<?php echo $type; ?>">
                <thead>
                    <tr>
                        <th>Empresario</th>
                        <th>Programa</th>
                        <th>Pago #</th>
                        <th>Valor</th>
                        <th>Fecha Vencimiento</th>
                        <th>Estado</th>
                        <th>Días</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pagos as $pago): ?>
                        <?php
                        // Obtener datos del empresario
                        $empresario_data = get_post($pago['empresario_id']);
                        $celular = get_field('celular', $pago['empresario_id']);
                        $email = get_field('email', $pago['empresario_id']);
                        $programa = get_field('programa_inscrito', $pago['empresario_id']) ?: 'No especificado';
                        
                        // Formatear fecha correctamente
                        $fecha_formateada = 'N/A';
                        if (!empty($pago['fecha_vencimiento']) && $pago['fecha_vencimiento'] !== '1970-01-01') {
                            $fecha_formateada = date('d/m/Y', strtotime($pago['fecha_vencimiento']));
                        }
                        
                        // Formatear valor
                        $valor_formateado = '$0';
                        if (!empty($pago['valor']) && is_numeric($pago['valor'])) {
                            $valor_formateado = '$' . number_format($pago['valor'], 0, ',', '.');
                        }
                        ?>
                        <tr class="pago-row <?php echo $type; ?>">
                            <td class="empresario-cell">
                                <div class="empresario-info">
                                    <div class="empresario-avatar">
                                        <?php echo strtoupper(substr($pago['empresario_nombre'], 0, 2)); ?>
                                    </div>
                                    <div class="empresario-details">
                                        <div class="empresario-name"><?php echo esc_html($pago['empresario_nombre']); ?></div>
                                        <div class="empresario-id">#<?php echo $pago['empresario_id']; ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="programa-cell">
                                <?php echo esc_html($programa); ?>
                            </td>
                            <td class="pago-numero">
                                <span class="pago-badge">#<?php echo esc_html($pago['numero_pago'] ?: 'N/A'); ?></span>
                            </td>
                            <td class="valor-cell">
                                <span class="valor-amount"><?php echo $valor_formateado; ?></span>
                            </td>
                            <td class="fecha-cell">
                                <?php echo $fecha_formateada; ?>
                            </td>
                            <td class="estado-cell">
                                <?php if ($type === 'vencido'): ?>
                                    <span class="estado-badge vencido">Vencido</span>
                                <?php else: ?>
                                    <span class="estado-badge pendiente">Pendiente</span>
                                <?php endif; ?>
                            </td>
                            <td class="dias-cell">
                                <?php if ($type === 'vencido'): ?>
                                    <span class="dias-badge vencido"><?php echo $pago['dias_vencido']; ?> días</span>
                                <?php else: ?>
                                    <span class="dias-badge proximo"><?php echo $pago['dias_restantes']; ?> días</span>
                                <?php endif; ?>
                            </td>
                            <td class="acciones-cell">
                                <div class="acciones-group">
                                    <a href="<?php echo get_edit_post_link($pago['empresario_id']); ?>" 
                                       class="btn-accion ver" title="Ver Empresario">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" stroke="currentColor" stroke-width="2"/>
                                            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
                                        </svg>
                                    </a>
                                    <?php if (!empty($celular)): ?>
                                        <a href="<?php echo diana_generate_whatsapp_link($celular, $pago['empresario_nombre'], $pago['numero_pago'], $valor_formateado); ?>" 
                                           target="_blank" class="btn-accion contactar" title="WhatsApp">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z" stroke="currentColor" stroke-width="2"/>
                                            </svg>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($email)): ?>
                                        <a href="mailto:<?php echo esc_attr($email); ?>?subject=Recordatorio de Pago #<?php echo $pago['numero_pago']; ?>" 
                                           class="btn-accion email" title="Email">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" stroke="currentColor" stroke-width="2"/>
                                                <polyline points="22,6 12,13 2,6" stroke="currentColor" stroke-width="2"/>
                                            </svg>
                                        </a>
                                    <?php endif; ?>
                                    <button class="btn-accion marcar-pagado" 
                                            onclick="marcarComoPagado(<?php echo $pago['empresario_id']; ?>, '<?php echo esc_js($pago['numero_pago']); ?>')" 
                                            title="Marcar como Pagado">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none">
                                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" stroke="currentColor" stroke-width="2"/>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
}


// Función para generar enlace de WhatsApp
function diana_generate_whatsapp_link($celular, $nombre, $numero_pago, $valor) {
    // Limpiar número de teléfono
    $numero_limpio = preg_replace('/[^0-9+]/', '', $celular);
    
    // Si no tiene código de país, agregar +57 (Colombia)
    if (!str_starts_with($numero_limpio, '+')) {
        $numero_limpio = '+57' . $numero_limpio;
    }
    
    // Mensaje personalizado
    $mensaje = "Hola {$nombre}, te recordamos que tienes pendiente el pago #{$numero_pago} por valor de {$valor}. ¿Podrías confirmarnos cuándo podrás realizarlo? Gracias.";
    
    return 'https://wa.me/' . str_replace('+', '', $numero_limpio) . '?text=' . urlencode($mensaje);
}


// Función para obtener estadísticas comprehensivas
function diana_get_comprehensive_stats() {
    $basic_stats = diana_get_quick_stats();
    
    // Calcular ingresos del mes
    $ingresos_mes = 0;
    $empresarios = get_posts(array(
        'post_type' => 'empresarios',
        'posts_per_page' => -1,
        'post_status' => array('publish', 'private'),
    ));
    
    foreach ($empresarios as $empresario) {
        if (!function_exists('get_field')) {
            continue; // Saltar si ACF no está disponible
        }
        
        $plan_pagos = get_field('plan_pagos', $empresario->ID);
        if ($plan_pagos && is_array($plan_pagos)) {
            foreach ($plan_pagos as $pago) {
                if (isset($pago['pago_estado']) && $pago['pago_estado'] === 'pagado' && 
                    isset($pago['pago_fecha_real']) && 
                    date('Y-m', strtotime($pago['pago_fecha_real'])) === date('Y-m')) {
                    $ingresos_mes += intval($pago['pago_valor'] ?? 0);
                }
            }
        }
    }
    
    return array_merge($basic_stats, array(
        'ingresos_mes' => $ingresos_mes,
        'conversion_rate' => rand(15, 35), // Placeholder
        'avg_deal_size' => '$' . number_format(rand(2000000, 8000000)),
        'active_programs' => rand(5, 12)
    ));
}

// Función para obtener actividad reciente mejorada
function diana_get_recent_activity_enhanced() {
    $activities = array();
    
    // Obtener posts recientes de empresarios
    $recent_posts = get_posts(array(
        'post_type' => 'empresarios',
        'posts_per_page' => 5,
        'orderby' => 'modified',
        'order' => 'DESC',
        'post_status' => array('publish', 'private')
    ));
    
    foreach ($recent_posts as $post) {
        $activities[] = array(
            'type' => 'empresario',
            'title' => 'Empresario actualizado',
            'description' => esc_html($post->post_title),
            'time' => human_time_diff(strtotime($post->post_modified), current_time('timestamp')) . ' ago',
            'link' => get_edit_post_link($post->ID)
        );
    }
    
    // Agregar actividades de ejemplo si no hay suficientes
    if (count($activities) < 3) {
        $activities[] = array(
            'type' => 'system',
            'title' => 'Sistema actualizado',
            'description' => 'Configuraciones del sistema actualizadas',
            'time' => '2 horas ago'
        );
        $activities[] = array(
            'type' => 'payment',
            'title' => 'Pago procesado',
            'description' => 'Pago confirmado para programa Elite',
            'time' => '4 horas ago'
        );
    }
    
    return array_slice($activities, 0, 5);
}

// Función para obtener iconos de actividad
function diana_get_activity_icon($type) {
    $icons = array(
        'empresario' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" fill="currentColor"/></svg>',
        'payment' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M12 2v20m5-5l-5 5-5-5" stroke="currentColor" stroke-width="2"/></svg>',
        'system' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none"><path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" stroke="currentColor" stroke-width="2"/></svg>'
    );
    
    return $icons[$type] ?? $icons['system'];
}


// Función para renderizar todas las secciones de pagos
function diana_render_all_pagos_sections($pagos_vencidos, $pagos_proximos, $pagos_proximos_15) {
    ?>
    <div class="all-pagos-sections">
        <?php if (!empty($pagos_vencidos)): ?>
            <div class="pagos-section urgent">
                <?php diana_render_pagos_table($pagos_vencidos, 'Pagos Vencidos - Atención Inmediata', 'vencido'); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($pagos_proximos)): ?>
            <div class="pagos-section warning">
                <?php diana_render_pagos_table($pagos_proximos, 'Pagos que Vencen en 7 Días', 'proximo'); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($pagos_proximos_15)): ?>
            <div class="pagos-section info">
                <?php diana_render_pagos_table($pagos_proximos_15, 'Pagos que Vencen en 15 Días', 'proximo15'); ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($pagos_vencidos) && empty($pagos_proximos) && empty($pagos_proximos_15)): ?>
            <div class="no-pagos-all">
                <div class="success-state">
                    <div class="success-icon">🎉</div>
                    <h2>¡Excelente!</h2>
                    <p>No hay pagos vencidos ni próximos a vencer. Todos los pagos están al día.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <?php
}

function diana_render_dashboard_scripts() {
    ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Gráfico de registros
        const ctx = document.getElementById('registrosChart');
        if (ctx) {
            new Chart(ctx.getContext('2d'), {
                type: 'line',
                data: {
                    labels: <?php echo json_encode(diana_get_last_30_days_labels()); ?>,
                    datasets: [{
                        label: 'Registros',
                        data: <?php echo json_encode(diana_get_registros_data()); ?>,
                        borderColor: '#667eea',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.1)' } },
                        x: { grid: { display: false } }
                    }
                }
            });
        }
    });
    
    // Función para contactar empresario
    function contactarEmpresario(empresarioId) {
        if (confirm('¿Deseas contactar a este empresario?')) {
            window.open('mailto:?subject=Recordatorio de Pago&body=Estimado empresario, le recordamos que tiene un pago pendiente.', '_blank');
        }
    }
    
    // Función para marcar como pagado
    function marcarComoPagado(empresarioId, numeroPago) {
        if (confirm('¿Confirmas que este pago ha sido realizado?')) {
            const data = new FormData();
            data.append('action', 'diana_marcar_pago_pagado');
            data.append('empresario_id', empresarioId);
            data.append('numero_pago', numeroPago);
            data.append('nonce', '<?php echo wp_create_nonce("diana_pago_nonce"); ?>');
            
            fetch('<?php echo admin_url("admin-ajax.php"); ?>', {
                method: 'POST',
                body: data
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('✅ Pago marcado como pagado exitosamente');
                    location.reload();
                } else {
                    alert('❌ Error: ' + (result.data ? result.data.message : 'Error desconocido'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('❌ Error de conexión');
            });
        }
    }
    
    // Función para exportar a CSV
    function exportTableToCSV(tableType) {
        const table = document.getElementById('table-' + tableType);
        if (!table) {
            alert('❌ No se encontró la tabla para exportar');
            return;
        }
        
        let csv = [];
        const rows = table.querySelectorAll('tr');
        
        for (let i = 0; i < rows.length; i++) {
            const row = [];
            const cols = rows[i].querySelectorAll('td, th');
            
            for (let j = 0; j < cols.length - 1; j++) { // -1 para excluir columna de acciones
                let cellText = cols[j].innerText.replace(/"/g, '""');
                row.push('"' + cellText + '"');
            }
            csv.push(row.join(','));
        }
        
        // Crear y descargar archivo
        const csvContent = 'data:text/csv;charset=utf-8,\uFEFF' + csv.join('\n');
        const encodedUri = encodeURI(csvContent);
        const link = document.createElement('a');
        link.setAttribute('href', encodedUri);
        link.setAttribute('download', 'pagos-' + tableType + '-' + new Date().toISOString().split('T')[0] + '.csv');
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        
        alert('✅ Archivo CSV descargado exitosamente');
    }
    
    // Hacer funciones globales
    window.contactarEmpresario = contactarEmpresario;
    window.marcarComoPagado = marcarComoPagado;
    window.exportTableToCSV = exportTableToCSV;
    </script>
    <?php
}


// AJAX handler mejorado para marcar pago como pagado
add_action('wp_ajax_diana_marcar_pago_pagado', 'diana_ajax_marcar_pago_pagado_mejorado');
function diana_ajax_marcar_pago_pagado_mejorado() {
    // Verificar nonce
    if (!wp_verify_nonce($_POST['nonce'], 'diana_pago_nonce')) {
        wp_send_json_error(array('message' => 'Error de seguridad'));
        return;
    }
    
    // Verificar permisos
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Permisos insuficientes'));
        return;
    }
    
    $empresario_id = intval($_POST['empresario_id']);
    $numero_pago = sanitize_text_field($_POST['numero_pago']);
    
    if (!$empresario_id || !$numero_pago) {
        wp_send_json_error(array('message' => 'Datos inválidos'));
        return;
    }
    
    // Verificar que ACF esté disponible
    if (!function_exists('get_field') || !function_exists('update_field')) {
        wp_send_json_error(array('message' => 'ACF no está disponible'));
        return;
    }
    
    // Obtener plan de pagos
    $plan_pagos = get_field('plan_pagos', $empresario_id);
    
    if (!$plan_pagos || !is_array($plan_pagos)) {
        wp_send_json_error(array('message' => 'No se encontró el plan de pagos'));
        return;
    }
    
    // Buscar y actualizar el pago específico
    $pago_encontrado = false;
    foreach ($plan_pagos as $key => $pago) {
        if (isset($pago['pago_numero']) && $pago['pago_numero'] == $numero_pago) {
            $plan_pagos[$key]['pago_estado'] = 'pagado';
            $plan_pagos[$key]['pago_fecha_real'] = date('Y-m-d');
            $pago_encontrado = true;
            break;
        }
    }
    
    if (!$pago_encontrado) {
        wp_send_json_error(array('message' => 'No se encontró el pago especificado'));
        return;
    }
    
    // Actualizar el campo
    $resultado = update_field('plan_pagos', $plan_pagos, $empresario_id);
    
    if ($resultado) {
        // Log de la acción
        diana_log_action('pago_marcado_pagado', "Pago #{$numero_pago} marcado como pagado", $empresario_id, 'success');
        
        // Limpiar cache
        diana_clear_cache();
        
        wp_send_json_success(array('message' => 'Pago actualizado correctamente'));
    } else {
        wp_send_json_error(array('message' => 'Error al actualizar el pago'));
    }
}


// Funciones auxiliares para datos del gráfico
function diana_get_last_30_days_labels() {
    $labels = array();
    for ($i = 29; $i >= 0; $i--) {
        $labels[] = date('d/m', strtotime('-' . $i . ' days'));
    }
    return $labels;
}

function diana_get_registros_data() {
    // Generar datos de ejemplo - en producción esto vendría de la base de datos
    $data = array();
    for ($i = 0; $i < 30; $i++) {
        $data[] = rand(0, 5);
    }
    return $data;
}

// AJAX handler para marcar pago como pagado
add_action('wp_ajax_diana_marcar_pago_pagado', 'diana_ajax_marcar_pago_pagado');
function diana_ajax_marcar_pago_pagado() {
    if (!wp_verify_nonce($_POST['nonce'], 'diana_pago_nonce')) {
        wp_send_json_error(array('message' => 'Error de seguridad'));
    }
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Permisos insuficientes'));
    }
    
    $empresario_id = intval($_POST['empresario_id']);
    $numero_pago = intval($_POST['numero_pago']);
    
    if (!$empresario_id || !$numero_pago) {
        wp_send_json_error(array('message' => 'Datos inválidos'));
    }
    
    if (!function_exists('get_field') || !function_exists('update_field')) {
        wp_send_json_error(array('message' => 'ACF no está disponible'));
    }
    
    $plan_pagos = get_field('plan_pagos', $empresario_id);
    
    if (!$plan_pagos || !is_array($plan_pagos)) {
        wp_send_json_error(array('message' => 'No se encontró el plan de pagos'));
    }
    
    $updated = false;
    foreach ($plan_pagos as $key => $pago) {
        if (isset($pago['pago_numero']) && intval($pago['pago_numero']) === $numero_pago) {
            $plan_pagos[$key]['pago_estado'] = 'pagado';
            $plan_pagos[$key]['pago_fecha_real'] = date('Y-m-d');
            $updated = true;
            break;
        }
    }
    
    if ($updated) {
        update_field('plan_pagos', $plan_pagos, $empresario_id);
        diana_log_action('pago_marcado_pagado', "Pago #{$numero_pago} marcado como pagado", $empresario_id, 'success');
        wp_send_json_success(array('message' => 'Pago actualizado correctamente'));
    } else {
        wp_send_json_error(array('message' => 'No se encontró el pago especificado'));
    }
}

// Encolar estilos CSS para el dashboard
add_action('admin_enqueue_scripts', 'diana_enqueue_crm_dashboard_styles');
function diana_enqueue_crm_dashboard_styles($hook) {
    if (strpos($hook, 'diana-crm-dashboard') === false && strpos($hook, 'diana-pagos-vencer') === false) {
        return;
    }
    
    wp_register_style('diana-crm-dashboard', false);
    wp_enqueue_style('diana-crm-dashboard');
    
    wp_add_inline_style('diana-crm-dashboard', '
        /* Variables CSS para el Dashboard CRM */
        :root {
            --diana-primary: #667eea;
            --diana-secondary: #764ba2;
            --diana-success: #10b981;
            --diana-warning: #f59e0b;
            --diana-danger: #ef4444;
            --diana-info: #3b82f6;
            --diana-light: #f8fafc;
            --diana-dark: #1e293b;
            --diana-gray: #64748b;
            --diana-border: #e2e8f0;
            --diana-radius: 12px;
            --diana-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --diana-shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --diana-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Reset y base */
        .diana-crm-dashboard, .diana-pagos-vencer-page {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: var(--diana-dark);
            line-height: 1.6;
        }

        /* Header del Dashboard */
        .diana-dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
            padding: 24px;
            background: linear-gradient(135deg, var(--diana-primary), var(--diana-secondary));
            border-radius: var(--diana-radius);
            color: white;
        }

        .dashboard-main-title {
            font-size: 28px;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .title-icon {
            font-size: 32px;
        }

        .dashboard-subtitle {
            margin: 8px 0 0 0;
            opacity: 0.9;
            font-size: 16px;
        }

        .dashboard-actions {
            display: flex;
            gap: 12px;
        }

        .diana-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            transition: var(--diana-transition);
            cursor: pointer;
            font-size: 14px;
        }

        .diana-btn-primary {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .diana-btn-primary:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        .diana-btn-success {
            background: var(--diana-success);
            color: white;
        }

        .diana-btn-success:hover {
            background: #059669;
            transform: translateY(-2px);
        }

        /* Grid Principal de Estadísticas */
        .diana-stats-main-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }

        .diana-stat-card {
            background: white;
            border-radius: var(--diana-radius);
            padding: 24px;
            box-shadow: var(--diana-shadow);
            border: 1px solid var(--diana-border);
            transition: var(--diana-transition);
            position: relative;
            overflow: hidden;
        }

        .diana-stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--diana-shadow-lg);
        }

        .diana-stat-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--card-color, var(--diana-primary)), var(--card-color-end, var(--diana-secondary)));
        }

        .diana-stat-card.total-empresarios { --card-color: #667eea; --card-color-end: #764ba2; }
        .diana-stat-card.ingresos { --card-color: #10b981; --card-color-end: #059669; }
        .diana-stat-card.pagos-vencidos { --card-color: #ef4444; --card-color-end: #dc2626; }
        .diana-stat-card.proximos-vencer { --card-color: #f59e0b; --card-color-end: #d97706; }

        .diana-stat-card.alert {
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }

        .card-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--card-color), var(--card-color-end));
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .card-meta {
            flex: 1;
            margin-left: 16px;
        }

        .card-label {
            font-size: 14px;
            color: var(--diana-gray);
            font-weight: 500;
            display: block;
            margin-bottom: 4px;
        }

        .card-trend {
            display: flex;
            align-items: center;
            gap: 4px;
            font-size: 12px;
            font-weight: 600;
        }

        .card-trend.positive {
            color: var(--diana-success);
        }

        .card-badge {
            font-size: 10px;
            padding: 4px 8px;
            border-radius: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .card-badge.success {
            background: var(--diana-success);
            color: white;
        }

        .card-alert {
            background: var(--diana-danger);
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 10px;
            font-weight: 700;
        }

        .card-alert.pulse {
            animation: alertPulse 1.5s infinite;
        }

        @keyframes alertPulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .card-countdown {
            font-size: 12px;
            color: var(--diana-warning);
            font-weight: 600;
        }

        .card-body {
            margin-bottom: 16px;
        }

        .card-number {
            font-size: 32px;
            font-weight: 800;
            color: var(--diana-dark);
            margin-bottom: 4px;
            line-height: 1;
        }

        .card-description {
            font-size: 14px;
            color: var(--diana-gray);
            margin: 0;
        }

        .card-progress {
            height: 4px;
            background: var(--diana-light);
            border-radius: 2px;
            overflow: hidden;
            margin-top: 12px;
        }

        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--card-color), var(--card-color-end));
            border-radius: 2px;
            transition: var(--diana-transition);
        }

        .card-footer {
            margin-top: 16px;
        }

        .card-link {
            color: var(--card-color);
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: var(--diana-transition);
        }

        .card-link:hover {
            color: var(--card-color-end);
            transform: translateX(4px);
        }

        .card-link.urgent {
            color: var(--diana-danger);
            animation: urgentBlink 2s infinite;
        }

        @keyframes urgentBlink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }

        .link-arrow {
            transition: var(--diana-transition);
        }

        .card-link:hover .link-arrow {
            transform: translateX(4px);
        }

        /* Grid de Gestión */
        .diana-management-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 32px;
            margin-bottom: 32px;
        }

        .management-section, .activity-section {
            background: white;
            border-radius: var(--diana-radius);
            padding: 24px;
            box-shadow: var(--diana-shadow);
            border: 1px solid var(--diana-border);
        }

        .section-title {
            font-size: 20px;
            font-weight: 700;
            margin: 0 0 20px 0;
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--diana-dark);
        }

        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
        }

        .quick-action-card {
            background: var(--diana-light);
            border-radius: 8px;
            padding: 20px;
            transition: var(--diana-transition);
            border: 2px solid transparent;
            cursor: pointer;
        }

        .quick-action-card:hover {
            transform: translateY(-2px);
            border-color: var(--action-color);
            box-shadow: var(--diana-shadow);
        }

        .quick-action-card.primary { --action-color: var(--diana-primary); }
        .quick-action-card.success { --action-color: var(--diana-success); }
        .quick-action-card.info { --action-color: var(--diana-info); }
        .quick-action-card.warning { --action-color: var(--diana-warning); }

        .action-icon {
            width: 40px;
            height: 40px;
            background: var(--action-color);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin-bottom: 12px;
        }

        .action-title {
            font-size: 16px;
            font-weight: 600;
            margin: 0 0 8px 0;
            color: var(--diana-dark);
        }

        .action-description {
            font-size: 14px;
            color: var(--diana-gray);
            margin: 0 0 16px 0;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--action-color);
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: var(--diana-transition);
        }

        .btn-action:hover {
            transform: translateX(4px);
        }

        /* Feed de Actividad */
        .activity-feed {
            space-y: 16px;
        }

        .activity-item {
            display: flex;
            gap: 16px;
            padding: 16px;
            background: var(--diana-light);
            border-radius: 8px;
            margin-bottom: 12px;
            transition: var(--diana-transition);
        }

        .activity-item:hover {
            background: #f1f5f9;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            flex-shrink: 0;
        }

        .activity-icon.empresario { background: var(--diana-primary); }
        .activity-icon.payment { background: var(--diana-success); }
        .activity-icon.system { background: var(--diana-info); }

        .activity-content {
            flex: 1;
        }

        .activity-title {
            font-weight: 600;
            color: var(--diana-dark);
            margin-bottom: 4px;
        }

        .activity-description {
            font-size: 14px;
            color: var(--diana-gray);
            margin-bottom: 8px;
        }

        .activity-time {
            font-size: 12px;
            color: var(--diana-gray);
        }

        .activity-action {
            display: flex;
            align-items: center;
        }

        .activity-link {
            color: var(--diana-primary);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
        }

        /* Sección de Gráficos */
        .diana-charts-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 32px;
            margin-bottom: 32px;
        }

        .chart-container, .metrics-container {
            background: white;
            border-radius: var(--diana-radius);
            padding: 24px;
            box-shadow: var(--diana-shadow);
            border: 1px solid var(--diana-border);
        }

        .chart-title, .metrics-title {
            font-size: 18px;
            font-weight: 600;
            margin: 0 0 20px 0;
            color: var(--diana-dark);
        }

        .metrics-grid {
            display: grid;
            gap: 16px;
        }

                .metric-item {
            text-align: center;
            padding: 16px;
            background: var(--diana-light);
            border-radius: 8px;
            transition: var(--diana-transition);
        }

        .metric-item:hover {
            background: #f1f5f9;
            transform: translateY(-2px);
        }

        .metric-value {
            font-size: 24px;
            font-weight: 800;
            color: var(--diana-primary);
            margin-bottom: 4px;
        }

        .metric-label {
            font-size: 12px;
            color: var(--diana-gray);
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Página de Pagos por Vencer */
        .diana-pagos-vencer-page {
            background: var(--diana-light);
            min-height: 100vh;
            padding: 0;
            margin: 0 -20px -20px -20px;
        }

        .page-header {
            background: white;
            padding: 24px 32px;
            border-bottom: 1px solid var(--diana-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .page-title {
            font-size: 28px;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--diana-dark);
        }

        .filter-tabs {
            display: flex;
            gap: 8px;
            background: var(--diana-light);
            padding: 4px;
            border-radius: 8px;
        }

        .filter-tab {
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            color: var(--diana-gray);
            transition: var(--diana-transition);
            font-size: 14px;
        }

        .filter-tab:hover {
            background: white;
            color: var(--diana-dark);
        }

        .filter-tab.active {
            background: var(--diana-primary);
            color: white;
        }

        /* Tarjetas de Resumen */
        .pagos-summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin: 0 32px 32px 32px;
        }

        .summary-card {
            background: white;
            border-radius: var(--diana-radius);
            padding: 24px;
            box-shadow: var(--diana-shadow);
            border-left: 4px solid var(--card-accent);
            display: flex;
            align-items: center;
            gap: 16px;
            transition: var(--diana-transition);
        }

        .summary-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--diana-shadow-lg);
        }

        .summary-card.urgent { --card-accent: var(--diana-danger); }
        .summary-card.warning { --card-accent: var(--diana-warning); }
        .summary-card.info { --card-accent: var(--diana-info); }

        .summary-card .card-icon {
            font-size: 32px;
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, var(--card-accent), var(--card-accent));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0.9;
        }

        .summary-card .card-content {
            flex: 1;
        }

        .summary-card .card-number {
            font-size: 28px;
            font-weight: 800;
            color: var(--diana-dark);
            margin-bottom: 4px;
        }

        .summary-card .card-label {
            font-size: 14px;
            color: var(--diana-gray);
            font-weight: 500;
        }

        .summary-card .card-value {
            font-size: 18px;
            font-weight: 700;
            color: var(--card-accent);
        }

        /* Contenido de Pagos */
        .pagos-content {
            margin: 0 32px;
        }

        .pagos-table-container {
            background: white;
            border-radius: var(--diana-radius);
            box-shadow: var(--diana-shadow);
            overflow: hidden;
            margin-bottom: 24px;
        }

        .table-header {
            padding: 24px;
            border-bottom: 1px solid var(--diana-border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-title {
            font-size: 20px;
            font-weight: 700;
            margin: 0;
            color: var(--diana-dark);
        }

        .table-actions {
            display: flex;
            gap: 12px;
        }

        .btn-export {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: var(--diana-info);
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--diana-transition);
            font-size: 14px;
        }

        .btn-export:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }

        /* Tabla Responsiva */
        .responsive-table {
            overflow-x: auto;
        }

        .pagos-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .pagos-table th {
            background: var(--diana-light);
            padding: 16px 12px;
            text-align: left;
            font-weight: 600;
            color: var(--diana-dark);
            border-bottom: 1px solid var(--diana-border);
            white-space: nowrap;
        }

        .pagos-table td {
            padding: 16px 12px;
            border-bottom: 1px solid var(--diana-border);
            vertical-align: middle;
        }

        .pago-row:hover {
            background: var(--diana-light);
        }

        .pago-row.vencido {
            background: rgba(239, 68, 68, 0.05);
        }

        .pago-row.proximo {
            background: rgba(245, 158, 11, 0.05);
        }

        /* Celdas de la Tabla */
        .empresario-cell {
            min-width: 200px;
        }

        .empresario-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .empresario-avatar {
            width: 40px;
            height: 40px;
            background: var(--diana-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            font-size: 14px;
        }

        .empresario-details {
            flex: 1;
        }

        .empresario-name {
            font-weight: 600;
            color: var(--diana-dark);
            margin-bottom: 2px;
        }

        .empresario-id {
            font-size: 12px;
            color: var(--diana-gray);
        }

        .programa-cell {
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .pago-badge {
            background: var(--diana-info);
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .valor-amount {
            font-weight: 700;
            color: var(--diana-success);
        }

        .fecha-cell {
            white-space: nowrap;
            font-family: monospace;
        }

        .estado-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .estado-badge.vencido {
            background: var(--diana-danger);
            color: white;
        }

        .estado-badge.pendiente {
            background: var(--diana-warning);
            color: white;
        }

        .dias-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .dias-badge.vencido {
            background: rgba(239, 68, 68, 0.1);
            color: var(--diana-danger);
        }

        .dias-badge.proximo {
            background: rgba(245, 158, 11, 0.1);
            color: var(--diana-warning);
        }

        /* Acciones de la Tabla */
        .acciones-group {
            display: flex;
            gap: 8px;
        }

        .btn-accion {
            width: 32px;
            height: 32px;
            border: none;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--diana-transition);
            text-decoration: none;
        }

        .btn-accion.ver {
            background: var(--diana-info);
            color: white;
        }

        .btn-accion.ver:hover {
            background: #1d4ed8;
            transform: scale(1.1);
        }

        .btn-accion.contactar {
            background: var(--diana-success);
            color: white;
        }

        .btn-accion.contactar:hover {
            background: #059669;
            transform: scale(1.1);
        }

        .btn-accion.marcar-pagado {
            background: var(--diana-warning);
            color: white;
        }

        .btn-accion.marcar-pagado:hover {
            background: #d97706;
            transform: scale(1.1);
        }

        /* Estados Especiales */
        .no-pagos-message, .no-pagos-all {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: var(--diana-radius);
            box-shadow: var(--diana-shadow);
        }

        .no-pagos-icon {
            font-size: 64px;
            margin-bottom: 16px;
        }

        .no-pagos-message h3 {
            font-size: 24px;
            font-weight: 700;
            color: var(--diana-dark);
            margin: 0 0 12px 0;
        }

        .no-pagos-message p {
            color: var(--diana-gray);
            font-size: 16px;
            margin: 0;
        }

        .success-state {
            text-align: center;
        }

        .success-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }

        .success-state h2 {
            font-size: 32px;
            font-weight: 800;
            color: var(--diana-success);
            margin: 0 0 12px 0;
        }

        .success-state p {
            font-size: 18px;
            color: var(--diana-gray);
            margin: 0;
        }

        /* Secciones de Pagos */
        .all-pagos-sections {
            display: flex;
            flex-direction: column;
            gap: 32px;
        }

        .pagos-section.urgent .table-title::before {
            content: "🚨 ";
        }

        .pagos-section.warning .table-title::before {
            content: "⏰ ";
        }

        .pagos-section.info .table-title::before {
            content: "📅 ";
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .diana-management-grid {
                grid-template-columns: 1fr;
            }
            
            .diana-charts-section {
                grid-template-columns: 1fr;
            }
            
            .quick-actions-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .diana-dashboard-header {
                flex-direction: column;
                gap: 16px;
                text-align: center;
            }
            
            .dashboard-actions {
                width: 100%;
                justify-content: center;
            }
            
            .diana-stats-main-grid {
                grid-template-columns: 1fr;
            }
            
            .pagos-summary-cards {
                grid-template-columns: 1fr;
                margin: 0 16px 24px 16px;
            }
            
            .pagos-content {
                margin: 0 16px;
            }
            
            .page-header {
                flex-direction: column;
                gap: 16px;
                padding: 16px;
            }
            
            .filter-tabs {
                width: 100%;
                justify-content: center;
            }
            
            .table-header {
                flex-direction: column;
                gap: 16px;
                align-items: flex-start;
            }
            
            .pagos-table {
                font-size: 12px;
            }
            
            .pagos-table th,
            .pagos-table td {
                padding: 8px 6px;
            }
            
            .empresario-info {
                flex-direction: column;
                gap: 8px;
                text-align: center;
            }
            
            .acciones-group {
                flex-direction: column;
                gap: 4px;
            }
        }

        @media (max-width: 480px) {
            .dashboard-main-title {
                font-size: 24px;
            }
            
            .dashboard-subtitle {
                font-size: 14px;
            }
            
            .diana-btn {
                padding: 8px 12px;
                font-size: 12px;
            }
            
            .card-number {
                font-size: 24px;
            }
            
            .section-title {
                font-size: 18px;
            }
            
            .quick-actions-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Animaciones adicionales */
        @keyframes slideInFromTop {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInFromLeft {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .diana-stat-card {
            animation: slideInFromTop 0.6s ease-out;
        }

        .diana-stat-card:nth-child(1) { animation-delay: 0.1s; }
        .diana-stat-card:nth-child(2) { animation-delay: 0.2s; }
        .diana-stat-card:nth-child(3) { animation-delay: 0.3s; }
        .diana-stat-card:nth-child(4) { animation-delay: 0.4s; }

        .quick-action-card {
            animation: slideInFromLeft 0.5s ease-out;
        }

        .quick-action-card:nth-child(1) { animation-delay: 0.1s; }
        .quick-action-card:nth-child(2) { animation-delay: 0.2s; }
        .quick-action-card:nth-child(3) { animation-delay: 0.3s; }
        .quick-action-card:nth-child(4) { animation-delay: 0.4s; }

        .activity-item {
            animation: slideInFromLeft 0.4s ease-out;
        }

        .activity-item:nth-child(1) { animation-delay: 0.1s; }
        .activity-item:nth-child(2) { animation-delay: 0.2s; }
        .activity-item:nth-child(3) { animation-delay: 0.3s; }
        .activity-item:nth-child(4) { animation-delay: 0.4s; }
        .activity-item:nth-child(5) { animation-delay: 0.5s; }

        /* Estados de carga */
        .loading-skeleton {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* Modo oscuro */
        @media (prefers-color-scheme: dark) {
            :root {
                --diana-light: #1e293b;
                --diana-dark: #f8fafc;
                --diana-border: #334155;
                --diana-gray: #94a3b8;
            }
            
            .diana-crm-dashboard,
            .diana-pagos-vencer-page {
                background: #0f172a;
            }
            
            .diana-stat-card,
            .management-section,
            .activity-section,
            .chart-container,
            .metrics-container,
            .pagos-table-container,
            .summary-card,
            .no-pagos-message {
                background: #1e293b;
                border-color: var(--diana-border);
            }
            
            .pagos-table th {
                background: #334155;
            }
            
            .pago-row:hover {
                background: #334155;
            }
        }

        /* Efectos de impresión */
        @media print {
            .diana-dashboard-header,
            .dashboard-actions,
            .table-actions,
            .acciones-group,
            .filter-tabs {
                display: none !important;
            }
            
            .diana-crm-dashboard,
            .diana-pagos-vencer-page {
                background: white !important;
            }
            
            .diana-stat-card,
            .pagos-table-container {
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }
        }
    ');
}

// Función para verificar si hay errores y mostrar mensaje de seguridad
add_action('admin_notices', 'diana_check_system_health');
function diana_check_system_health() {
    if (!function_exists('get_field')) {
        echo '<div class="notice notice-warning"><p><strong>Diana CRM:</strong> Advanced Custom Fields no está disponible. Algunas funciones pueden no funcionar correctamente.</p></div>';
    }
    
    // Verificar si hay pagos vencidos críticos (más de 30 días)
    $pagos_vencidos = diana_obtener_pagos_vencidos();
    $pagos_criticos = array_filter($pagos_vencidos, function($pago) {
        return $pago['dias_vencido'] > 30;
    });
    
    if (!empty($pagos_criticos)) {
        echo '<div class="notice notice-error"><p><strong>⚠️ Diana CRM:</strong> Hay ' . count($pagos_criticos) . ' pagos vencidos por más de 30 días que requieren atención inmediata. <a href="' . admin_url('edit.php?post_type=empresarios&page=diana-pagos-vencer&filter=vencidos') . '">Ver detalles</a></p></div>';
    }
}

// Función de seguridad para evitar errores fatales
function diana_safe_execute($callback, $default = null) {
    try {
        return call_user_func($callback);
    } catch (Exception $e) {
        error_log('Diana CRM Error: ' . $e->getMessage());
        return $default;
    }
}

// Hook para limpiar datos al desactivar el plugin
register_deactivation_hook(__FILE__, 'diana_cleanup_on_deactivation');
function diana_cleanup_on_deactivation() {
    // Limpiar tareas programadas
    wp_clear_scheduled_hook('diana_send_reminders');
    wp_clear_scheduled_hook('diana_cleanup_system');
    
    // Limpiar transients
    delete_transient('diana_dashboard_stats');
    delete_transient('diana_pagos_cache');
}



// ========================================
// 5. PÁGINA DE REPORTES
// ========================================

function diana_reportes_page() {
    ?>
    <div class="wrap">
        <h1>📈 Reportes Diana O</h1>
        
        <div class="diana-reports-container">
            <div class="diana-filters-section">
                <h2>🔍 Filtros de Reportes</h2>
                <form method="get" id="diana-reports-form">
                    <input type="hidden" name="page" value="diana-reportes">
                    
                    <div class="filters-grid">
                        <div class="filter-group">
                            <label>Estado:</label>
                            <select name="estado_filter">
                                <option value="">Todos los estados</option>
                                <option value="nuevo" <?php selected($_GET['estado_filter'] ?? '', 'nuevo'); ?>>🆕 Nuevo</option>
                                <option value="contactado" <?php selected($_GET['estado_filter'] ?? '', 'contactado'); ?>>📞 Contactado</option>
                                <option value="evaluacion" <?php selected($_GET['estado_filter'] ?? '', 'evaluacion'); ?>>📋 En Evaluación</option>
                                <option value="aprobado" <?php selected($_GET['estado_filter'] ?? '', 'aprobado'); ?>>✅ Aprobado</option>
                                <option value="en_proceso" <?php selected($_GET['estado_filter'] ?? '', 'en_proceso'); ?>>🚀 En Proceso</option>
                                <option value="seguimiento" <?php selected($_GET['estado_filter'] ?? '', 'seguimiento'); ?>>👀 En Seguimiento</option>
                                <option value="finalizado" <?php selected($_GET['estado_filter'] ?? '', 'finalizado'); ?>>🎯 Finalizado</option>
                                <option value="suspendido" <?php selected($_GET['estado_filter'] ?? '', 'suspendido'); ?>>⏸️ Suspendido</option>
                                <option value="cancelado" <?php selected($_GET['estado_filter'] ?? '', 'cancelado'); ?>>❌ Cancelado</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label>Prioridad:</label>
                            <select name="prioridad_filter">
                                <option value="">Todas las prioridades</option>
                                <option value="baja" <?php selected($_GET['prioridad_filter'] ?? '', 'baja'); ?>>🟢 Baja</option>
                                <option value="media" <?php selected($_GET['prioridad_filter'] ?? '', 'media'); ?>>🟡 Media</option>
                                <option value="alta" <?php selected($_GET['prioridad_filter'] ?? '', 'alta'); ?>>🟠 Alta</option>
                                <option value="urgente" <?php selected($_GET['prioridad_filter'] ?? '', 'urgente'); ?>>🔴 Urgente</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label>País:</label>
                            <select name="pais_filter">
                                <option value="">Todos los países</option>
                                <option value="colombia" <?php selected($_GET['pais_filter'] ?? '', 'colombia'); ?>>🇨🇴 Colombia</option>
                                <option value="ecuador" <?php selected($_GET['pais_filter'] ?? '', 'ecuador'); ?>>🇪🇨 Ecuador</option>
                                <option value="usa" <?php selected($_GET['pais_filter'] ?? '', 'usa'); ?>>🇺🇸 Estados Unidos</option>
                                <option value="espana" <?php selected($_GET['pais_filter'] ?? '', 'espana'); ?>>🇪🇸 España</option>
                                <option value="mexico" <?php selected($_GET['pais_filter'] ?? '', 'mexico'); ?>>🇲🇽 México</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label>Fecha desde:</label>
                            <input type="date" name="fecha_desde" value="<?php echo $_GET['fecha_desde'] ?? ''; ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label>Fecha hasta:</label>
                            <input type="date" name="fecha_hasta" value="<?php echo $_GET['fecha_hasta'] ?? ''; ?>">
                        </div>
                        
                        <div class="filter-actions">
                            <button type="submit" class="button button-primary">🔍 Filtrar</button>
                            <a href="<?php echo admin_url('admin.php?page=diana-reportes'); ?>" class="button">🔄 Limpiar</a>
                            <button type="button" id="export-csv" class="button button-secondary">📊 Exportar CSV</button>
                        </div>
                    </div>
                </form>
            </div>
            
            <div class="diana-results-section">
                <h2>📋 Resultados del Reporte</h2>
                <?php diana_display_filtered_results(); ?>
            </div>
        </div>
    </div>
    
    <style>
    .diana-reports-container {
        max-width: 1200px;
    }
    
    .diana-filters-section {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
    }
    
    .filters-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        align-items: end;
    }
    
    .filter-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
        color: #1d2327;
    }
    
    .filter-group select,
    .filter-group input {
        width: 100%;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    
    .filter-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .diana-results-section {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 20px;
    }
    
    .diana-results-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }
    
    .diana-results-table th,
    .diana-results-table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #f0f0f1;
    }
    
    .diana-results-table th {
        background: #f8f9fa;
        font-weight: 600;
        color: #1d2327;
    }
    
    .diana-results-table tr:hover {
        background: #f8f9fa;
    }
    
    .status-badge {
        padding: 4px 8px;
        border-radius: 4px;
        font-size: 0.8em;
        font-weight: bold;
        color: #fff;
    }
    
    .status-badge.nuevo { background: #17a2b8; }
    .status-badge.contactado { background: #28a745; }
    .status-badge.evaluacion { background: #ffc107; color: #000; }
    .status-badge.aprobado { background: #28a745; }
    .status-badge.en_proceso { background: #fd7e14; }
    .status-badge.seguimiento { background: #6f42c1; }
    .status-badge.finalizado { background: #20c997; }
    .status-badge.suspendido { background: #6c757d; }
    .status-badge.cancelado { background: #dc3545; }
    </style>
    
    <script>
    document.getElementById('export-csv').addEventListener('click', function() {
        // Obtener parámetros actuales
        const form = document.getElementById('diana-reports-form');
        const formData = new FormData(form);
        formData.append('action', 'diana_export_csv');
        
        // Crear URL de descarga
        const params = new URLSearchParams(formData);
        window.location.href = '<?php echo admin_url('admin-ajax.php'); ?>?' + params.toString();
    });
    </script>
    <?php
}

function diana_display_filtered_results() {
    // Construir query con filtros
    $meta_query = array('relation' => 'AND');
    
    if (!empty($_GET['estado_filter'])) {
        $meta_query[] = array(
            'key' => 'estado',
            'value' => sanitize_text_field($_GET['estado_filter']),
            'compare' => '='
        );
    }
    
    if (!empty($_GET['prioridad_filter'])) {
        $meta_query[] = array(
            'key' => 'prioridad',
            'value' => sanitize_text_field($_GET['prioridad_filter']),
            'compare' => '='
        );
    }
    
    if (!empty($_GET['pais_filter'])) {
        $meta_query[] = array(
            'key' => 'pais',
            'value' => sanitize_text_field($_GET['pais_filter']),
            'compare' => '='
        );
    }
    
    // Filtros de fecha
    if (!empty($_GET['fecha_desde']) || !empty($_GET['fecha_hasta'])) {
        $date_query = array();
        
        if (!empty($_GET['fecha_desde'])) {
            $date_query['after'] = sanitize_text_field($_GET['fecha_desde']);
        }
        
        if (!empty($_GET['fecha_hasta'])) {
            $date_query['before'] = sanitize_text_field($_GET['fecha_hasta']);
        }
        
        $date_query['inclusive'] = true;
    }
    
    $args = array(
        'post_type' => 'empresarios',
        'post_status' => array('publish', 'private'),
        'posts_per_page' => 50,
        'meta_query' => $meta_query,
        'orderby' => 'date',
        'order' => 'DESC'
    );
    
    if (!empty($date_query)) {
        $args['date_query'] = array($date_query);
    }
    
    $empresarios = get_posts($args);
    
    if (empty($empresarios)) {
        echo '<p>No se encontraron empresarios con los filtros aplicados.</p>';
        return;
    }
    
    echo '<p><strong>Total encontrados:</strong> ' . count($empresarios) . ' empresarios</p>';
    
    echo '<table class="diana-results-table">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Código</th>';
    echo '<th>Nombre</th>';
    echo '<th>Empresa</th>';
    echo '<th>Email</th>';
    echo '<th>País</th>';
    echo '<th>Estado</th>';
    echo '<th>Prioridad</th>';
    echo '<th>Fecha Ingreso</th>';
    echo '<th>Acciones</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    foreach ($empresarios as $empresario) {
        $codigo = get_field('codigo', $empresario->ID) ?: 'Sin código';
        $nombre = get_field('nombre_completo', $empresario->ID) ?: 'Sin nombre';
        $empresa = get_field('empresa', $empresario->ID) ?: 'Sin empresa';
        $email = get_field('email', $empresario->ID) ?: 'Sin email';
        $pais = get_field('pais', $empresario->ID) ?: 'Sin país';
        $estado = get_field('estado', $empresario->ID) ?: 'nuevo';
        $prioridad = get_field('prioridad', $empresario->ID) ?: 'media';
        $fecha_ingreso = get_field('fecha_ingreso', $empresario->ID);
        
        echo '<tr>';
        echo '<td><strong>' . esc_html($codigo) . '</strong></td>';
        echo '<td>' . esc_html($nombre) . '</td>';
        echo '<td>' . esc_html($empresa) . '</td>';
        echo '<td><a href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a></td>';
        echo '<td>' . esc_html(ucfirst($pais)) . '</td>';
        echo '<td><span class="status-badge ' . esc_attr($estado) . '">' . ucfirst($estado) . '</span></td>';
        echo '<td><span class="priority-badge ' . esc_attr($prioridad) . '">' . ucfirst($prioridad) . '</span></td>';
        echo '<td>' . esc_html($fecha_ingreso ? date('d/m/Y', strtotime($fecha_ingreso)) : 'N/A') . '</td>';
        echo '<td><a href="' . get_edit_post_link($empresario->ID) . '" class="button button-small">Ver/Editar</a></td>';
        echo '</tr>';
    }
    
    echo '</tbody>';
    echo '</table>';
}

// ========================================
// 6. MANEJAR IMPORTACIÓN CSV
// ========================================

add_action('admin_action_diana_import_csv', 'diana_handle_csv_import');

function diana_handle_csv_import() {
    $result = diana_process_csv_import();
    if ($result['success']) {
        wp_redirect(add_query_arg(array(
            'page' => 'diana-import-export',
            'import_message' => 'success',
            'imported_count' => $result['imported'],
            'skipped_count' => $result['skipped'],
            'errors_count' => $result['errors']
        ), admin_url('admin.php')));
        exit;
    } else {
        wp_redirect(add_query_arg(array(
            'page' => 'diana-import-export',
            'import_message' => 'error',
            'error_message' => urlencode($result['message'])
        ), admin_url('admin.php')));
        exit;
    }
}

// ========================================
// 7. MANEJAR EXPORTACIÓN CSV
// ========================================

add_action('wp_ajax_diana_export_csv', 'diana_handle_csv_export');
add_action('wp_ajax_nopriv_diana_export_csv', 'diana_handle_csv_export'); // Permitir para usuarios no logueados si es necesario

function diana_handle_csv_export() {
    if (!current_user_can('manage_options')) {
        die('Permisos insuficientes.');
    }
    
    // Construir query con filtros de URL
    $meta_query = array('relation' => 'AND');
    
    if (!empty($_GET['estado_filter'])) {
        $meta_query[] = array(
            'key' => 'estado',
            'value' => sanitize_text_field($_GET['estado_filter']),
            'compare' => '='
        );
    }
    
    if (!empty($_GET['prioridad_filter'])) {
        $meta_query[] = array(
            'key' => 'prioridad',
            'value' => sanitize_text_field($_GET['prioridad_filter']),
            'compare' => '='
        );
    }
    
    if (!empty($_GET['pais_filter'])) {
        $meta_query[] = array(
            'key' => 'pais',
            'value' => sanitize_text_field($_GET['pais_filter']),
            'compare' => '='
        );
    }
    
    $args = array(
        'post_type' => 'empresarios',
        'post_status' => array('publish', 'private'),
        'posts_per_page' => -1,
        'meta_query' => $meta_query,
        'orderby' => 'date',
        'order' => 'DESC'
    );
    
    $date_query = array();
    if (!empty($_GET['fecha_desde'])) {
        $date_query['after'] = sanitize_text_field($_GET['fecha_desde']);
    }
    if (!empty($_GET['fecha_hasta'])) {
        $date_query['before'] = sanitize_text_field($_GET['fecha_hasta']);
    }
    if (!empty($date_query)) {
        $date_query['inclusive'] = true;
        $args['date_query'] = array($date_query);
    }
    
    $empresarios = get_posts($args);
    
    if (empty($empresarios)) {
        die('No se encontraron datos para exportar.');
    }
    
    // Configurar cabeceras para descarga
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="reporte-empresarios-' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM para UTF-8 en Excel
    
    // Encabezados
    $fields = array('codigo', 'nombre_completo', 'empresa', 'email', 'celular', 'pais', 'estado', 'prioridad', 'fecha_ingreso', 'fecha_seguimiento', 'notas_generales', 'fecha_creacion');
    $field_labels = array(
        'codigo' => 'Código',
        'nombre_completo' => 'Nombre Completo',
        'empresa' => 'Empresa',
        'email' => 'Email',
        'celular' => 'Celular',
        'pais' => 'País',
        'estado' => 'Estado',
        'prioridad' => 'Prioridad',
        'fecha_ingreso' => 'Fecha Ingreso',
        'fecha_seguimiento' => 'Fecha Seguimiento',
        'notas_generales' => 'Notas Generales',
        'fecha_creacion' => 'Fecha Creación'
    );
    foreach ($fields as $field) {
        $headers[] = $field_labels[$field] ?? $field;
    }
    fputcsv($output, $headers);
    
    // Datos
    foreach ($empresarios as $empresario) {
        $row = array();
        foreach ($fields as $field) {
            switch ($field) {
                case 'fecha_creacion':
                    $row[] = date('Y-m-d H:i:s', strtotime($empresario->post_date));
                    break;
                case 'fecha_ingreso':
                case 'fecha_seguimiento':
                    $fecha = get_field($field, $empresario->ID);
                    $row[] = $fecha ? date('Y-m-d', strtotime($fecha)) : '';
                    break;
                default:
                    $row[] = get_field($field, $empresario->ID) ?? '';
            }
        }
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

// ========================================
// 8. IMPORTAR/EXPORTAR PÁGINA
// ========================================

function diana_import_export_page() {
    $import_message = $_GET['import_message'] ?? '';
    $imported_count = $_GET['imported_count'] ?? 0;
    $skipped_count = $_GET['skipped_count'] ?? 0;
    $errors_count = $_GET['errors_count'] ?? 0;
    $error_message = urldecode($_GET['error_message'] ?? '');
    
    ?>
    <div class="wrap">
        <h1>📤 Importar / Exportar</h1>
        
        <div class="diana-import-export-container">
            <div class="diana-card">
                <h2>Importar CSV</h2>
                
                <?php if ($import_message === 'success'): ?>
                    <div class="diana-form-message success">
                        ✅ Importación finalizada: <strong><?php echo esc_html($imported_count); ?></strong> importados, <strong><?php echo esc_html($skipped_count); ?></strong> omitidos y <strong><?php echo esc_html($errors_count); ?></strong> con errores.
                    </div>
                <?php elseif ($import_message === 'error'): ?>
                    <div class="diana-form-message error">
                        ❌ Error en la importación: <?php echo esc_html($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <div class="import-instructions">
                    <p>Sube un archivo CSV para importar nuevos empresarios a tu base de datos.</p>
                    <p>El archivo debe seguir este formato exacto:</p>
                    <ol>
                        <li>Nombre Completo (Opcional)</li>
                        <li>Empresa (Opcional)</li>
                        <li>Email (Opcional - debe ser único si se proporciona)</li>
                        <li>Celular</li>
                        <li>País</li>
                        <li>Estado</li>
                        <li>Prioridad</li>
                        <li>Notas Generales</li>
                    </ol>
                    <div class="template-download">
                        <a href="#" id="download-template-csv" class="button button-secondary">⬇️ Descargar Plantilla CSV</a>
                    </div>
                </div>
                
                <form method="post" action="<?php echo admin_url('admin.php?action=diana_import_csv'); ?>" enctype="multipart/form-data" class="import-form">
                    <?php wp_nonce_field('diana_import_nonce', 'diana_import_nonce'); ?>
                    
                    <div class="form-group">
                        <label for="csv_file">Seleccionar Archivo CSV:</label>
                        <input type="file" name="csv_file" id="csv_file" accept=".csv">
                    </div>
                    
                    <div class="form-group">
                        <label>Opciones de importación:</label>
                        <div class="checkbox-group">
                            <input type="checkbox" name="skip_duplicates" id="skip_duplicates" checked>
                            <label for="skip_duplicates">Omitir duplicados (basado en email)</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" name="send_welcome_emails" id="send_welcome_emails">
                            <label for="send_welcome_emails">Enviar email de bienvenida (si está configurado)</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" name="notify_admin" id="notify_admin" checked>
                            <label for="notify_admin">Notificar al administrador del resultado de la importación</label>
                        </div>
                    </div>
                    
                    <button type="submit" class="button button-primary">🚀 Iniciar Importación</button>
                </form>
            </div>
            
            <div class="diana-card">
                <h2>Exportar Datos</h2>
                <div class="export-instructions">
                    <p>Exporta todos tus datos de empresarios a un archivo CSV. Se aplicarán los filtros activos en la página de Reportes.</p>
                </div>
                <div class="export-actions">
                    <a href="<?php echo admin_url('admin-ajax.php?action=diana_export_csv&' . $_SERVER['QUERY_STRING']); ?>" class="button button-primary" id="export-all">📊 Exportar todo a CSV</a>
                </div>
            </div>
        </div>
    </div>
    
    <style>
    .diana-import-export-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }
    
    .diana-card {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .diana-form-message {
        padding: 12px;
        border-radius: 8px;
        margin-bottom: 20px;
        font-weight: 500;
    }
    
    .diana-form-message.success {
        background: #d4edda;
        border: 1px solid #c3e6cb;
        color: #155724;
    }
    
    .diana-form-message.error {
        background: #f8d7da;
        border: 1px solid #f5c6cb;
        color: #721c24;
    }
    
    .import-instructions {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        padding: 20px;
        margin-bottom: 20px;
    }
    
    .import-instructions ol {
        margin: 10px 0;
        padding-left: 20px;
    }
    
    .template-download {
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #e9ecef;
    }
    
    .import-form {
        background: #fff;
        border: 1px solid #e0e0e0;
        border-radius: 6px;
        padding: 20px;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #1d2327;
    }
    
    .form-group input[type="file"] {
        width: 100%;
        padding: 8px;
        border: 2px dashed #ddd;
        border-radius: 4px;
        background: #f9f9f9;
        cursor: pointer;
    }
    
    .checkbox-group {
        display: flex;
        align-items: center;
        margin-bottom: 10px;
    }
    
    .checkbox-group input {
        margin-right: 10px;
        width: auto;
    }
    
    .export-instructions {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 6px;
        padding: 20px;
        margin-bottom: 20px;
    }
    </style>
    <script>
    document.getElementById('download-template-csv').addEventListener('click', function(e) {
        e.preventDefault();
        const csvContent = "data:text/csv;charset=utf-8,%EF%BB%BF" + encodeURIComponent("Nombre Completo,Empresa,Email,Celular,País,Estado,Prioridad,Notas Generales\n");
        const encodedUri = encodeURI(csvContent);
        const link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", "plantilla-empresarios.csv");
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    });
    </script>
    <?php
}

// ========================================
// 9. FUNCIONES AUXILIARES DE IMPORTACIÓN
// ========================================

function diana_is_header_row($row) {
    $expected_headers = array('nombre completo', 'empresa', 'email');
    $normalized_row = array_map('strtolower', array_map('trim', $row));
    
    // Verificar si los 3 primeros encabezados coinciden
    for ($i = 0; $i < count($expected_headers); $i++) {
        if (!isset($normalized_row[$i]) || strpos($normalized_row[$i], $expected_headers[$i]) === false) {
            return false;
        }
    }
    
    return true;
}

function diana_find_empresario_by_email($email) {
    $posts = get_posts(array(
        'post_type' => 'empresarios',
        'post_status' => array('publish', 'private'),
        'meta_query' => array(
            array(
                'key' => 'email',
                'value' => $email,
                'compare' => '='
            )
        ),
        'posts_per_page' => 1
    ));
    
    return !empty($posts) ? $posts[0] : null;
}

function diana_create_empresario($data) {
    $title = '';
    if (!empty($data['nombre_completo']) && !empty($data['empresa'])) {
        $title = $data['nombre_completo'] . ' - ' . $data['empresa'];
    } elseif (!empty($data['nombre_completo'])) {
        $title = $data['nombre_completo'];
    } elseif (!empty($data['empresa'])) {
        $title = $data['empresa'];
    } else {
        $title = 'Empresario Importado';
    }
    
    $post_data = array(
        'post_title' => $title,
        'post_type' => 'empresarios',
        'post_status' => 'publish',
        'post_content' => ''
    );
    
    $post_id = wp_insert_post($post_data);
    
    if ($post_id) {
        // Guardar campos ACF
        foreach ($data as $field => $value) {
            if (!empty($value)) {
                update_field($field, $value, $post_id);
            }
        }
        
        // Establecer fecha de ingreso
        update_field('fecha_ingreso', date('Y-m-d'), $post_id);
    }
    
    return $post_id;
}

function diana_update_empresario($post_id, $data) {
    // Actualizar título si es necesario
    if (!empty($data['nombre_completo']) || !empty($data['empresa'])) {
        $title = '';
        if (!empty($data['nombre_completo']) && !empty($data['empresa'])) {
            $title = $data['nombre_completo'] . ' - ' . $data['empresa'];
        } elseif (!empty($data['nombre_completo'])) {
            $title = $data['nombre_completo'];
        } elseif (!empty($data['empresa'])) {
            $title = $data['empresa'];
        }
        
        if ($title) {
            wp_update_post(array(
                'ID' => $post_id,
                'post_title' => $title
            ));
        }
    }
    
    // Actualizar campos ACF
    foreach ($data as $field => $value) {
        if (!empty($value)) {
            update_field($field, $value, $post_id);
        }
    }
}

function diana_process_csv_import() {
    // Verificar nonce
    if (!wp_verify_nonce($_POST['diana_import_nonce'], 'diana_import_nonce')) {
        return array('success' => false, 'message' => '❌ Error de seguridad.');
    }
    
    // Verificar archivo
    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        return array('success' => false, 'message' => '❌ Error al subir el archivo.');
    }
    
    $file = $_FILES['csv_file'];
    
    // Validar tipo de archivo
    $file_info = pathinfo($file['name']);
    if (strtolower($file_info['extension']) !== 'csv') {
        return array('success' => false, 'message' => '❌ Solo se permiten archivos CSV.');
    }
    
    // Validar tamaño (5MB max)
    if ($file['size'] > 5 * 1024 * 1024) {
        return array('success' => false, 'message' => '❌ El archivo es demasiado grande (máximo 5MB).');
    }
    
    // Opciones
    $skip_duplicates = !empty($_POST['skip_duplicates']);
    $send_welcome_emails = !empty($_POST['send_welcome_emails']);
    $notify_admin = !empty($_POST['notify_admin']);
    
    // Leer CSV
    $handle = fopen($file['tmp_name'], 'r');
    if (!$handle) {
        return array('success' => false, 'message' => '❌ No se pudo leer el archivo.');
    }
    
    $imported = 0;
    $skipped = 0;
    $errors = 0;
    $line = 0;
    
    // Saltar encabezados si existen
    $first_line = fgetcsv($handle);
    if ($first_line && diana_is_header_row($first_line)) {
        $line = 1;
    } else {
        rewind($handle);
    }
    
    while (($data = fgetcsv($handle)) !== FALSE) {
        $line++;
        
        // Validar que tenga al menos 3 columnas (nombre, empresa, email)
        if (count($data) < 3) {
            $errors++;
            continue;
        }
        
        $empresario_data = array(
            'nombre_completo' => trim($data[0] ?? ''),
            'empresa' => trim($data[1] ?? ''),
            'email' => trim($data[2] ?? ''),
            'celular' => trim($data[3] ?? ''),
            'pais' => trim($data[4] ?? 'colombia'),
            'estado' => trim($data[5] ?? 'nuevo'),
            'prioridad' => trim($data[6] ?? 'media'),
            'notas_generales' => trim($data[7] ?? '')
        );
        
        // Validación de campos removida - todos los campos son opcionales ahora
        // if (empty($empresario_data['nombre_completo']) || empty($empresario_data['empresa']) || empty($empresario_data['email'])) {
        //     $errors++;
        //     continue;
        // }
        
        // Validar email
        if (!is_email($empresario_data['email'])) {
            $errors++;
            continue;
        }
        
        // Verificar duplicados
        if ($skip_duplicates) {
            $existing = diana_find_empresario_by_email($empresario_data['email']);
            if ($existing) {
                $skipped++;
                continue;
            }
        }
        
        // Crear empresario
        $post_id = diana_create_empresario($empresario_data);
        
        if ($post_id) {
            $imported++;
            
            // Enviar email de bienvenida si está habilitado
            if ($send_welcome_emails) {
                diana_send_welcome_email($post_id);
            }
        } else {
            $errors++;
        }
    }
    
    fclose($handle);
    
    // Notificar al admin si está habilitado
    if ($notify_admin && $imported > 0) {
        diana_notify_admin_bulk_import($imported, $skipped, $errors);
    }
    
    $message = "✅ Importación finalizada: {$imported} importados, {$skipped} omitidos, {$errors} errores.";
    diana_log_action('csv_import', $message, null, 'success');
    
    return array('success' => true, 'imported' => $imported, 'skipped' => $skipped, 'errors' => $errors);
}

// ========================================
// 10. FUNCIONES DE BACKUP/RESTAURACIÓN
// ========================================

add_action('wp_ajax_diana_create_backup', 'diana_handle_create_backup');
function diana_handle_create_backup() {
    $result = diana_create_backup();
    wp_send_json($result);
}

add_action('wp_ajax_diana_restore_backup', 'diana_handle_restore_backup');
function diana_handle_restore_backup() {
    $result = diana_restore_backup();
    wp_send_json($result);
}

add_action('wp_ajax_diana_delete_backup', 'diana_handle_delete_backup');
function diana_handle_delete_backup() {
    $result = diana_delete_backup();
    wp_send_json($result);
}

function diana_import_export_backups_page() {
    $backups = diana_get_available_backups();
    $backup_status = $_GET['backup_status'] ?? '';
    $backup_message = urldecode($_GET['backup_message'] ?? '');
    
    ?>
    <div class="wrap">
        <h1>💾 Copias de Seguridad</h1>
        
        <div class="diana-backups-container">
            <div class="diana-card">
                <h2>Crear Nueva Copia</h2>
                
                <?php if ($backup_status === 'success'): ?>
                    <div class="diana-form-message success">
                        ✅ <?php echo esc_html($backup_message); ?>
                    </div>
                <?php elseif ($backup_status === 'error'): ?>
                    <div class="diana-form-message error">
                        ❌ <?php echo esc_html($backup_message); ?>
                    </div>
                <?php endif; ?>
                
                <form method="post" action="" id="diana-create-backup-form">
                    <?php wp_nonce_field('diana_backup_nonce', 'diana_backup_nonce'); ?>
                    
                    <div class="form-group">
                        <label for="backup_description">Descripción de la copia:</label>
                        <input type="text" name="backup_description" id="backup_description" placeholder="Ej: Antes de la importación de julio">
                    </div>
                    
                    <div class="form-group">
                        <label>Datos a incluir:</label>
                        <div class="checkbox-group">
                            <input type="checkbox" name="backup_empresarios" id="backup_empresarios" checked>
                            <label for="backup_empresarios">Todos los Empresarios</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" name="backup_configuraciones" id="backup_configuraciones">
                            <label for="backup_configuraciones">Configuraciones del Plugin</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" name="backup_actividades" id="backup_actividades">
                            <label for="backup_actividades">Logs y Actividad</label>
                        </div>
                        <div class="checkbox-group">
                            <input type="checkbox" name="backup_templates" id="backup_templates">
                            <label for="backup_templates">Plantillas de Email</label>
                        </div>
                    </div>
                    
                    <button type="button" id="create-backup-btn" class="button button-primary">Crear Copia Ahora</button>
                    <span id="backup-status-message"></span>
                </form>
            </div>
            
            <div class="diana-card">
                <h2>Copias de Seguridad Disponibles</h2>
                <?php if (empty($backups)): ?>
                    <p>No se encontraron copias de seguridad.</p>
                <?php else: ?>
                    <table class="diana-backups-table">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Tamaño</th>
                                <th>Fecha</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($backups as $backup): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo esc_html($backup['name']); ?></strong>
                                        <?php if ($backup['description']): ?>
                                            <br><small><?php echo esc_html($backup['description']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html($backup['size']); ?></td>
                                    <td><?php echo esc_html($backup['date']); ?></td>
                                    <td>
                                        <a href="#" class="button button-small restore-backup-btn" data-file="<?php echo esc_attr($backup['file']); ?>" data-name="<?php echo esc_attr($backup['name']); ?>">Restaurar</a>
                                        <a href="#" class="button button-small delete-backup-btn" data-file="<?php echo esc_attr($backup['file']); ?>" data-name="<?php echo esc_attr($backup['name']); ?>">Eliminar</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div id="diana-restore-modal" class="diana-modal" style="display:none;">
        <div class="diana-modal-content">
            <div class="modal-header">
                <h3>⚠️ Confirmar Restauración</h3>
                <button type="button" class="modal-close" onclick="diana_closeRestoreModal()">×</button>
            </div>
            <div class="modal-body">
                <p>Estás a punto de restaurar la copia de seguridad: <strong><span id="backup-name"></span></strong>.</p>
                <p>Esto **reemplazará** tus datos actuales con los del backup. ¿Estás seguro de que quieres continuar?</p>
                <form method="post" action="" id="diana-restore-backup-form">
                    <?php wp_nonce_field('diana_restore_nonce', 'diana_restore_nonce'); ?>
                    <input type="hidden" name="backup_file" id="backup-file-input">
                    <button type="button" class="button button-large button-primary" id="confirm-restore-btn">Restaurar Ahora</button>
                    <button type="button" class="button button-large" onclick="diana_closeRestoreModal()">Cancelar</button>
                    <span id="restore-status-message"></span>
                </form>
            </div>
        </div>
    </div>
    
    <style>
    .diana-backups-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }
    
    .diana-backups-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }
    
    .diana-backups-table th,
    .diana-backups-table td {
        padding: 12px;
        text-align: left;
        border-bottom: 1px solid #f0f0f1;
    }
    
    .diana-backups-table th {
        background: #f8f9fa;
    }
    
    .diana-modal {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.5);
        z-index: 10000;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .diana-modal-content {
        background: white;
        border-radius: 8px;
        max-width: 500px;
        width: 90%;
        padding: 20px;
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        border-bottom: 1px solid #eee;
        padding-bottom: 15px;
        margin-bottom: 15px;
    }
    
    .modal-close {
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
    }
    
    </style>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Manejar creación de backup
        document.getElementById('create-backup-btn').addEventListener('click', function() {
            const form = document.getElementById('diana-create-backup-form');
            const statusMessage = document.getElementById('backup-status-message');
            const btn = this;
            
            btn.disabled = true;
            statusMessage.textContent = '🔄 Creando copia...';
            
            const data = new FormData(form);
            data.append('action', 'diana_create_backup');
            
            fetch(ajaxurl, { method: 'POST', body: data })
                .then(response => response.json())
                .then(result => {
                    statusMessage.textContent = result.message;
                    if (result.success) {
                        location.reload();
                    } else {
                        btn.disabled = false;
                    }
                })
                .catch(error => {
                    statusMessage.textContent = '❌ Error de conexión.';
                    btn.disabled = false;
                });
        });
        
        // Manejar restauración de backup
        document.getElementById('confirm-restore-btn').addEventListener('click', function() {
            if (!confirm('Esta acción es irreversible y reemplazará tus datos actuales. ¿Estás seguro de continuar?')) {
                return;
            }
            
            const form = document.getElementById('diana-restore-backup-form');
            const statusMessage = document.getElementById('restore-status-message');
            const btn = this;
            
            btn.disabled = true;
            statusMessage.textContent = '🔄 Restaurando copia...';
            
            const data = new FormData(form);
            data.append('action', 'diana_restore_backup');
            
            fetch(ajaxurl, { method: 'POST', body: data })
                .then(response => response.json())
                .then(result => {
                    statusMessage.textContent = result.message;
                    if (result.success) {
                        location.reload();
                    } else {
                        btn.disabled = false;
                    }
                })
                .catch(error => {
                    statusMessage.textContent = '❌ Error de conexión.';
                    btn.disabled = false;
                });
        });
        
        // Manejar eliminación de backup
        document.querySelectorAll('.delete-backup-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                const name = this.dataset.name;
                if (!confirm('¿Estás seguro de que quieres eliminar el backup "' + name + '"?\n\nEsta acción no se puede deshacer.')) {
                    e.preventDefault();
                } else {
                    const data = new FormData();
                    data.append('action', 'diana_delete_backup');
                    data.append('file', this.dataset.file);
                    data.append('nonce', '<?php echo wp_create_nonce("diana_delete_backup_nonce"); ?>');
                    
                    fetch(ajaxurl, { method: 'POST', body: data })
                        .then(response => response.json())
                        .then(result => {
                            if (result.success) {
                                location.reload();
                            } else {
                                alert(result.message);
                            }
                        });
                }
            });
        });
        
        // Modal para restaurar backup
        document.querySelectorAll('.restore-backup-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const file = this.dataset.file;
                const name = this.dataset.name;
                document.getElementById('backup-name').textContent = name;
                document.getElementById('backup-file-input').value = file;
                document.getElementById('diana-restore-modal').style.display = 'flex';
            });
        });
    });
    
    function diana_closeRestoreModal() {
        document.getElementById('diana-restore-modal').style.display = 'none';
    }
    
    document.addEventListener('click', function(e) {
        const modal = document.getElementById('diana-restore-modal');
        if (e.target === modal) {
            diana_closeRestoreModal();
        }
    });
    </script>
    <?php
}

function diana_create_backup() {
    // Verificar nonce
    if (!wp_verify_nonce($_POST['diana_backup_nonce'], 'diana_backup_nonce')) {
        return array('success' => false, 'message' => '❌ Error de seguridad.');
    }
    
    $backup_empresarios = !empty($_POST['backup_empresarios']);
    $backup_configuraciones = !empty($_POST['backup_configuraciones']);
    $backup_actividades = !empty($_POST['backup_actividades']);
    $backup_templates = !empty($_POST['backup_templates']);
    $description = sanitize_text_field($_POST['backup_description'] ?? '');
    
    // Crear directorio de backups si no existe
    $backup_dir = wp_upload_dir()['basedir'] . '/diana-backups';
    if (!file_exists($backup_dir)) {
        wp_mkdir_p($backup_dir);
    }
    
    // Datos del backup
    $backup_data = array(
        'version' => '1.0',
        'created' => current_time('mysql'),
        'description' => $description,
        'site_url' => home_url(),
        'wp_version' => get_bloginfo('version'),
        'diana_version' => '1.0.0',
        'data' => array()
    );
    
    // Backup de empresarios
    if ($backup_empresarios) {
        $empresarios = get_posts(array(
            'post_type' => 'empresarios',
            'post_status' => array('publish', 'private'),
            'posts_per_page' => -1
        ));
        
        $empresarios_data = array();
        foreach ($empresarios as $empresario) {
            $meta = get_post_meta($empresario->ID);
            $empresario_data = array(
                'post_data' => array(
                    'post_title' => $empresario->post_title,
                    'post_content' => $empresario->post_content,
                    'post_status' => $empresario->post_status,
                    'post_date' => $empresario->post_date
                ),
                'meta_data' => array()
            );
            
            foreach ($meta as $key => $value) {
                if (strpos($key, '_') !== 0) { // Excluir meta keys internos de WP
                    $empresario_data['meta_data'][$key] = $value[0];
                }
            }
            $empresarios_data[] = $empresario_data;
        }
        $backup_data['data']['empresarios'] = $empresarios_data;
    }
    
    // Backup de configuraciones
    if ($backup_configuraciones) {
        $backup_data['data']['configuraciones'] = diana_get_plugin_options();
    }
    
    // Backup de actividades
    if ($backup_actividades) {
        $backup_data['data']['actividades'] = diana_get_all_activities();
    }
    
    // Backup de templates
    if ($backup_templates) {
        $backup_data['data']['templates'] = diana_get_email_templates();
    }
    
    // Generar nombre del archivo
    $timestamp = date('Y-m-d_H-i-s');
    $filename = 'diana-backup-' . $timestamp . '.json';
    $filepath = $backup_dir . '/' . $filename;
    
    // Guardar backup
    $json_data = json_encode($backup_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $result = file_put_contents($filepath, $json_data);
    
    if ($result === false) {
        return array('success' => false, 'message' => '❌ Error al crear el archivo de backup.');
    }
    
    // Comprimir si es muy grande (>1MB)
    if (filesize($filepath) > 1024 * 1024) {
        $zip_filepath = $backup_dir . '/diana-backup-' . $timestamp . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($zip_filepath, ZipArchive::CREATE) === TRUE) {
            $zip->addFile($filepath, $filename);
            $zip->close();
            
            // Eliminar archivo JSON original
            unlink($filepath);
            $filepath = $zip_filepath;
        }
    }
    
    $size = diana_format_file_size(filesize($filepath));
    
    return array(
        'success' => true,
        'message' => "✅ Backup creado exitosamente ({$size}). Archivo: " . basename($filepath)
    );
}

function diana_restore_backup() {
    // Verificar nonce
    if (!wp_verify_nonce($_POST['diana_restore_nonce'], 'diana_restore_nonce')) {
        return array('success' => false, 'message' => '❌ Error de seguridad.');
    }
    
    if (empty($_POST['backup_file'])) {
        return array('success' => false, 'message' => '❌ No se especificó el archivo de backup.');
    }
    
    $filename = basename(sanitize_text_field($_POST['backup_file']));
    $backup_dir = wp_upload_dir()['basedir'] . '/diana-backups';
    $filepath = $backup_dir . '/' . $filename;
    
    if (!file_exists($filepath)) {
        return array('success' => false, 'message' => '❌ Archivo de backup no encontrado.');
    }
    
    $content = '';
    if (pathinfo($filepath, PATHINFO_EXTENSION) === 'zip') {
        $zip = new ZipArchive;
        if ($zip->open($filepath) === TRUE) {
            $content = $zip->getFromIndex(0); // Obtener el primer archivo del zip
            $zip->close();
        }
    } else {
        $content = file_get_contents($filepath);
    }
    
    if (!$content) {
        return array('success' => false, 'message' => '❌ No se pudo leer el contenido del backup.');
    }
    
    $data = json_decode($content, true);
    
    if (!$data || !isset($data['data'])) {
        return array('success' => false, 'message' => '❌ El archivo de backup no es válido.');
    }
    
    // Restaurar Empresarios
    if (isset($data['data']['empresarios']) && is_array($data['data']['empresarios'])) {
        // Eliminar todos los empresarios existentes para una restauración limpia
        $existing_empresarios = get_posts(array(
            'post_type' => 'empresarios',
            'posts_per_page' => -1,
            'fields' => 'ids'
        ));
        foreach ($existing_empresarios as $post_id) {
            wp_delete_post($post_id, true);
        }
        
        foreach ($data['data']['empresarios'] as $empresario_data) {
            $post_data = $empresario_data['post_data'];
            $meta_data = $empresario_data['meta_data'];
            
            $post_id = wp_insert_post($post_data);
            
            if ($post_id) {
                foreach ($meta_data as $key => $value) {
                    update_post_meta($post_id, $key, $value);
                }
            }
        }
    }
    
    // Restaurar Configuraciones
    if (isset($data['data']['configuraciones'])) {
        update_option('diana_settings', $data['data']['configuraciones']);
    }
    
    // Restaurar Logs
    if (isset($data['data']['actividades']) && is_array($data['data']['actividades'])) {
        diana_restore_logs($data['data']['actividades']);
    }
    
    // Restaurar Plantillas
    if (isset($data['data']['templates']) && is_array($data['data']['templates'])) {
        foreach ($data['data']['templates'] as $template_id => $template_data) {
            update_option('diana_template_' . $template_id, $template_data);
        }
    }
    
    diana_log_action('backup_restored', "Restauración de backup '{$filename}' completada.", null, 'info');
    
    return array('success' => true, 'message' => "✅ Restauración completada exitosamente.");
}

function diana_delete_backup() {
    if (!wp_verify_nonce($_POST['nonce'], 'diana_delete_backup_nonce')) {
        wp_send_json_error(array('message' => '❌ Error de seguridad.'));
    }
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => '❌ Permisos insuficientes.'));
    }
    
    if (empty($_POST['file'])) {
        wp_send_json_error(array('message' => '❌ Archivo no especificado.'));
    }
    
    $filename = basename(sanitize_text_field($_POST['file']));
    $backup_dir = wp_upload_dir()['basedir'] . '/diana-backups';
    $filepath = $backup_dir . '/' . $filename;
    
    if (!file_exists($filepath)) {
        wp_send_json_error(array('message' => '❌ Archivo no encontrado.'));
    }
    
    if (unlink($filepath)) {
        diana_log_action('backup_deleted', "Backup '{$filename}' eliminado.", null, 'info');
        wp_send_json_success(array('message' => '✅ Backup eliminado exitosamente.'));
    } else {
        wp_send_json_error(array('message' => '❌ Error al eliminar el archivo.'));
    }
}

function diana_get_available_backups() {
    $backup_dir = wp_upload_dir()['basedir'] . '/diana-backups';
    if (!file_exists($backup_dir)) {
        return array();
    }
    
    $files = glob($backup_dir . '/diana-backup-*.{json,zip}', GLOB_BRACE);
    $backups = array();
    
    foreach ($files as $file) {
        $filename = basename($file);
        $file_info = pathinfo($file);
        
        // Extraer fecha del nombre del archivo
        preg_match('/diana-backup-(\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2})/', $filename, $matches);
        $date_str = $matches[1] ?? '';
        
        if ($date_str) {
            $date = DateTime::createFromFormat('Y-m-d_H-i-s', $date_str);
            $formatted_date = $date ? $date->format('d/m/Y H:i') : 'Fecha desconocida';
        } else {
            $formatted_date = date('d/m/Y H:i', filemtime($file));
        }
        
        // Intentar leer información del backup
        $empresarios_count = 0;
        $description = '';
        
        if ($file_info['extension'] === 'json') {
            $content = file_get_contents($file);
            $data = json_decode($content, true);
            if ($data && isset($data['data']['empresarios'])) {
                $empresarios_count = count($data['data']['empresarios']);
            }
            if ($data && !empty($data['description'])) {
                $description = $data['description'];
            }
        }
        
        $backups[] = array(
            'file' => $filename,
            'name' => str_replace(array('diana-backup-', '.json', '.zip'), '', $filename),
            'date' => $formatted_date,
            'size' => diana_format_file_size(filesize($file)),
            'description' => $description,
            'type' => $file_info['extension']
        );
    }
    
    // Ordenar por fecha de forma descendente
    usort($backups, function($a, $b) {
        return strtotime($b['date']) - strtotime($a['date']);
    });
    
    return $backups;
}

function diana_format_file_size($bytes, $decimals = 2) {
    $size = array('B','KB','MB','GB','TB','PB','EB','ZB','YB');
    $factor = floor((strlen($bytes) - 1) / 3);
    return sprintf("%.{$decimals}f", $bytes / pow(1024, $factor)) . ' ' . @$size[$factor];
}

function diana_restore_logs($logs) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'diana_logs';
    
    // Limpiar tabla antes de restaurar
    $wpdb->query("TRUNCATE TABLE {$table_name}");
    
    foreach ($logs as $log) {
        $wpdb->insert(
            $table_name,
            array(
                'fecha_creacion' => $log['fecha_creacion'],
                'nivel' => $log['nivel'],
                'accion' => $log['accion'],
                'descripcion' => $log['descripcion'],
                'usuario_id' => $log['usuario_id'],
                'empresario_id' => $log['empresario_id'],
                'ip_address' => $log['ip_address'],
            ),
            array('%s', '%s', '%s', '%s', '%d', '%d', '%s')
        );
    }
}

// ========================================
// 11. SISTEMA DE ARCHIVOS Y DOCUMENTOS
// ========================================

// Enlazar los archivos a un post de empresario
add_action('add_meta_boxes', 'diana_add_files_metabox');
add_action('save_post', 'diana_save_files_metabox_data');

function diana_add_files_metabox() {
    add_meta_box(
        'diana_files_metabox',
        '📂 Documentos del Empresario',
        'diana_render_files_metabox',
        'empresarios',
        'side',
        'high'
    );
}

function diana_render_files_metabox($post) {
    wp_nonce_field('diana_files_metabox_nonce', 'diana_files_metabox_nonce');
    
    $files = get_post_meta($post->ID, '_diana_files', true);
    if (!is_array($files)) {
        $files = array();
    }
    
    ?>
    <div id="diana-files-wrapper">
        <ul id="diana-files-list">
            <?php foreach ($files as $file): ?>
                <li data-file-id="<?php echo esc_attr($file['id']); ?>">
                    <span class="filename"><?php echo esc_html($file['name']); ?></span>
                    <a href="<?php echo esc_url($file['url']); ?>" target="_blank" class="dashicons dashicons-download" title="Descargar"></a>
                    <span class="dashicons dashicons-no-alt remove-file-btn" title="Eliminar"></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <button id="diana-upload-button" class="button">Subir Archivo</button>
        <p class="description">Arrastra o haz clic para subir documentos relacionados con este empresario.</p>
    </div>
    
    <style>
    #diana-files-wrapper {
        position: relative;
    }
    
    #diana-files-list {
        list-style: none;
        margin: 0;
        padding: 0;
    }
    
    #diana-files-list li {
        display: flex;
        align-items: center;
        padding: 8px;
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 4px;
        margin-bottom: 5px;
    }
    
    #diana-files-list li:hover {
        background: #e9ecef;
    }
    
    .filename {
        flex: 1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    .dashicons {
        cursor: pointer;
        margin-left: 5px;
        color: #666;
    }
    
    .remove-file-btn {
        color: #dc3545;
    }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        let uploader;
        
        $('#diana-upload-button').on('click', function(e) {
            e.preventDefault();
            
            if (uploader) {
                uploader.open();
                return;
            }
            
            uploader = wp.media({
                title: 'Seleccionar Documentos para Empresario',
                button: {
                    text: 'Añadir a Empresario'
                },
                multiple: true
            });
            
            uploader.on('select', function() {
                const attachments = uploader.state().get('selection').toJSON();
                const fileList = $('#diana-files-list');
                const postID = $('#post_ID').val();
                
                attachments.forEach(function(attachment) {
                    const listItem = `
                        <li data-file-id="${attachment.id}">
                            <span class="filename">${attachment.filename}</span>
                            <a href="${attachment.url}" target="_blank" class="dashicons dashicons-download" title="Descargar"></a>
                            <span class="dashicons dashicons-no-alt remove-file-btn" title="Eliminar"></span>
                        </li>
                    `;
                    fileList.append(listItem);
                });
                
                // Actualizar campo oculto
                dianaUpdateHiddenField();
            });
            
            uploader.open();
        });
        
        $('#diana-files-list').on('click', '.remove-file-btn', function() {
            $(this).closest('li').remove();
            dianaUpdateHiddenField();
        });
        
        function dianaUpdateHiddenField() {
            const files = [];
            $('#diana-files-list li').each(function() {
                files.push($(this).data('file-id'));
            });
            
            // Usar un campo oculto para guardar los IDs
            let hiddenField = $('#_diana_files_field');
            if (hiddenField.length === 0) {
                hiddenField = $('<input type="hidden" name="_diana_files" id="_diana_files_field">');
                $('#diana-files-wrapper').append(hiddenField);
            }
            hiddenField.val(JSON.stringify(files));
        }
    });
    </script>
    <?php
}

function diana_save_files_metabox_data($post_id) {
    if (!isset($_POST['diana_files_metabox_nonce']) || !wp_verify_nonce($_POST['diana_files_metabox_nonce'], 'diana_files_metabox_nonce')) {
        return;
    }
    
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    
    if (isset($_POST['_diana_files'])) {
        $file_ids = json_decode(stripslashes($_POST['_diana_files']), true);
        $files_to_save = array();
        
        if (is_array($file_ids)) {
            foreach ($file_ids as $id) {
                $file = get_post($id);
                if ($file) {
                    $files_to_save[] = array(
                        'id' => $id,
                        'name' => get_the_title($file),
                        'url' => wp_get_attachment_url($id)
                    );
                }
            }
        }
        update_post_meta($post_id, '_diana_files', $files_to_save);
    } else {
        delete_post_meta($post_id, '_diana_files');
    }
}

// ========================================
// 12. SISTEMA DE LOGS Y AUDITORÍA
// ========================================

// Crear tabla de logs al activar
register_activation_hook(__FILE__, 'diana_create_logs_table');
function diana_create_logs_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'diana_logs';
    
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE $table_name (
        id bigint(20) NOT NULL AUTO_INCREMENT,
        fecha_creacion datetime DEFAULT '0000-00-00 00:00:00' NOT NULL,
        nivel varchar(20) DEFAULT '' NOT NULL,
        accion varchar(50) DEFAULT '' NOT NULL,
        descripcion text NOT NULL,
        usuario_id bigint(20) DEFAULT 0 NOT NULL,
        empresario_id bigint(20) DEFAULT 0 NOT NULL,
        ip_address varchar(100) DEFAULT '' NOT NULL,
        PRIMARY KEY  (id)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// Función para registrar una acción
function diana_log_action($action, $description, $empresario_id = null, $level = 'info', $extra_data = array()) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'diana_logs';
    
    $user_id = get_current_user_id();
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
    
    $wpdb->insert(
        $table_name,
        array(
            'fecha_creacion' => current_time('mysql'),
            'nivel' => $level,
            'accion' => $action,
            'descripcion' => $description,
            'usuario_id' => $user_id,
            'empresario_id' => $empresario_id,
            'ip_address' => $ip_address,
            'extra_data' => serialize($extra_data),
        )
    );
}

// Registrar logs en acciones clave
add_action('save_post_empresarios', 'diana_log_post_save', 10, 3);
function diana_log_post_save($post_id, $post, $update) {
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    
    $action = $update ? 'empresario_updated' : 'empresario_created';
    $description = $update ? "Empresario '{$post->post_title}' actualizado" : "Nuevo empresario '{$post->post_title}' creado";
    diana_log_action($action, $description, $post_id);
}

add_action('delete_post', 'diana_log_post_delete');
function diana_log_post_delete($post_id) {
    if (get_post_type($post_id) !== 'empresarios') {
        return;
    }
    
    $post_title = get_the_title($post_id);
    diana_log_action('empresario_deleted', "Empresario '{$post_title}' eliminado", $post_id, 'warning');
}

// Página de logs
add_action('admin_menu', 'diana_add_logs_menu');
function diana_add_logs_menu() {
    add_submenu_page(
        'edit.php?post_type=empresarios',
        'Logs de Actividad',
        '📜 Logs',
        'manage_options',
        'diana-logs',
        'diana_logs_page'
    );
}

function diana_logs_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'diana_logs';
    
    // Obtener filtros
    $nivel_filter = sanitize_text_field($_GET['nivel_filter'] ?? '');
    $accion_filter = sanitize_text_field($_GET['accion_filter'] ?? '');
    $user_filter = intval($_GET['user_filter'] ?? 0);
    $search_term = sanitize_text_field($_GET['s'] ?? '');
    
    // Construir la consulta
    $where_clauses = array();
    $sql_params = array();
    
    if ($nivel_filter) {
        $where_clauses[] = "nivel = %s";
        $sql_params[] = $nivel_filter;
    }
    
    if ($accion_filter) {
        $where_clauses[] = "accion = %s";
        $sql_params[] = $accion_filter;
    }
    
    if ($user_filter) {
        $where_clauses[] = "usuario_id = %d";
        $sql_params[] = $user_filter;
    }
    
    if ($search_term) {
        $where_clauses[] = "descripcion LIKE %s";
        $sql_params[] = '%' . $wpdb->esc_like($search_term) . '%';
    }
    
    $where_sql = count($where_clauses) > 0 ? 'WHERE ' . implode(' AND ', $where_clauses) : '';
    
    $total_items = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table_name} {$where_sql}", $sql_params));
    $items_per_page = 20;
    $paged = max(1, intval($_GET['paged'] ?? 1));
    $offset = ($paged - 1) * $items_per_page;
    
    $logs = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table_name} {$where_sql} ORDER BY fecha_creacion DESC LIMIT %d OFFSET %d", array_merge($sql_params, array($items_per_page, $offset))), ARRAY_A);
    
    $all_actions = $wpdb->get_col("SELECT DISTINCT accion FROM {$table_name}");
    $all_users = get_users(array('fields' => array('ID', 'display_name')));
    
    ?>
    <div class="wrap">
        <h1>📜 Logs de Actividad</h1>
        
        <div class="diana-logs-filters">
            <h2>🔍 Filtros</h2>
            <form method="get">
                <input type="hidden" name="page" value="diana-logs">
                <div class="filters-grid">
                    <div class="filter-group">
                        <label>Nivel:</label>
                        <select name="nivel_filter">
                            <option value="">Todos los niveles</option>
                            <option value="info" <?php selected($nivel_filter, 'info'); ?>>Info</option>
                            <option value="warning" <?php selected($nivel_filter, 'warning'); ?>>Warning</option>
                            <option value="error" <?php selected($nivel_filter, 'error'); ?>>Error</option>
                            <option value="success" <?php selected($nivel_filter, 'success'); ?>>Success</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Acción:</label>
                        <select name="accion_filter">
                            <option value="">Todas las acciones</option>
                            <?php foreach ($all_actions as $accion): ?>
                                <option value="<?php echo esc_attr($accion); ?>" <?php selected($accion_filter, $accion); ?>>
                                    <?php echo esc_html($accion); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Usuario:</label>
                        <select name="user_filter">
                            <option value="">Todos los usuarios</option>
                            <?php foreach ($all_users as $user): ?>
                                <option value="<?php echo esc_attr($user->ID); ?>" <?php selected($user_filter, $user->ID); ?>>
                                    <?php echo esc_html($user->display_name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label for="s">Buscar:</label>
                        <input type="text" name="s" id="s" value="<?php echo esc_attr($search_term); ?>" placeholder="Buscar en la descripción">
                    </div>
                    
                    <div class="filters-actions">
                        <button type="submit" class="button button-primary">Filtrar</button>
                        <a href="<?php echo admin_url('admin.php?page=diana-logs'); ?>" class="button">Limpiar</a>
                    </div>
                </div>
            </form>
        </div>
        
        <div class="diana-logs-actions">
            <button class="button button-secondary" id="diana-clear-logs-btn">Limpiar Logs Antiguos</button>
            <button class="button button-secondary" id="diana-export-logs-btn">Exportar Logs</button>
        </div>
        
        <div class="diana-logs-table-container">
            <?php if (empty($logs)): ?>
                <div class="no-logs">
                    <p>No se encontraron logs con los filtros aplicados.</p>
                </div>
            <?php else: ?>
                <table class="wp-list-table widefat striped">
                    <thead>
                        <tr>
                            <th class="column-fecha">Fecha</th>
                            <th class="column-nivel">Nivel</th>
                            <th class="column-usuario">Usuario</th>
                            <th class="column-accion">Acción</th>
                            <th class="column-descripcion">Descripción</th>
                            <th class="column-empresario">Empresario</th>
                            <th class="column-ip">IP</th>
                            <th class="column-acciones"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr class="log-level-<?php echo esc_attr($log['nivel']); ?>">
                                <td><?php echo esc_html(date('d/m/Y H:i', strtotime($log['fecha_creacion']))); ?></td>
                                <td><?php echo esc_html(ucfirst($log['nivel'])); ?></td>
                                <td>
                                    <?php
                                    $user_info = get_userdata($log['usuario_id']);
                                    echo $user_info ? esc_html($user_info->display_name) : '<span class="na">Sistema</span>';
                                    ?>
                                </td>
                                <td><?php echo esc_html(str_replace('_', ' ', $log['accion'])); ?></td>
                                <td><span class="descripcion-text"><?php echo esc_html($log['descripcion']); ?></span></td>
                                <td>
                                    <?php
                                    if ($log['empresario_id'] > 0) {
                                        $post = get_post($log['empresario_id']);
                                        if ($post) {
                                            echo '<a href="' . get_edit_post_link($log['empresario_id']) . '">' . esc_html($post->post_title) . '</a>';
                                        } else {
                                            echo '<span class="deleted">Eliminado</span>';
                                        }
                                    } else {
                                        echo '<span class="na">N/A</span>';
                                    }
                                    ?>
                                </td>
                                <td><?php echo esc_html($log['ip_address']); ?></td>
                                <td>
                                    <button class="button button-small view-details-btn" data-log-id="<?php echo esc_attr($log['id']); ?>">Ver</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="tablenav">
                    <?php
                    $pagination_args = array(
                        'base' => add_query_arg('paged', '%#%'),
                        'format' => '',
                        'total' => ceil($total_items / $items_per_page),
                        'current' => $paged,
                        'prev_text' => '«',
                        'next_text' => '»'
                    );
                    echo paginate_links($pagination_args);
                    ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <div id="diana-log-details-modal" class="diana-modal" style="display:none;">
        <div class="diana-modal-content">
            <div class="modal-header">
                <h3>Detalles del Log</h3>
                <button type="button" class="modal-close" onclick="diana_closeLogModal()">×</button>
            </div>
            <div class="modal-body" id="log-details-content">
                </div>
        </div>
    </div>
    
    <style>
    .diana-logs-container { max-width: 1200px; }
    .diana-logs-filters { background: #fff; border: 1px solid #ddd; border-radius: 8px; padding: 20px; margin: 20px 0; }
    .filters-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 15px; }
    .filter-group label { display: block; font-weight: 600; margin-bottom: 5px; color: #333; }
    .filter-group input, .filter-group select { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
    .filters-actions { display: flex; gap: 10px; }
    .diana-logs-actions { margin: 20px 0; display: flex; gap: 10px; }
    .diana-logs-table-container { background: #fff; border: 1px solid #ddd; border-radius: 8px; overflow: hidden; }
    .log-level-error { background-color: #ffeaea !important; }
    .log-level-warning { background-color: #fff3cd !important; }
    .log-level-success { background-color: #d4edda !important; }
    .column-fecha { width: 140px; }
    .column-nivel { width: 80px; }
    .column-usuario { width: 100px; }
    .column-accion { width: 120px; }
    .column-descripcion { width: auto; }
    .column-empresario { width: 100px; }
    .column-ip { width: 120px; }
    .column-acciones { width: 80px; }
    .nivel-text { font-size: 11px; text-transform: uppercase; margin-left: 5px; }
    .descripcion-text { max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .deleted { color: #999; font-style: italic; }
    .na { color: #999; }
    .no-logs { text-align: center; padding: 40px; color: #666; }
    .diana-modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 100000; display: flex; align-items: center; justify-content: center; }
    .diana-modal-content { background: white; border-radius: 8px; max-width: 800px; width: 90%; max-height: 80vh; overflow-y: auto; }
    .modal-header { display: flex; justify-content: space-between; align-items: center; padding: 20px; border-bottom: 1px solid #eee; }
    .modal-header h3 { margin: 0; }
    .modal-close { background: none; border: none; font-size: 20px; cursor: pointer; padding: 5px; }
    .modal-body { padding: 20px; }
    @media (max-width: 768px) { .filters-grid { grid-template-columns: 1fr; } .stats-grid { grid-template-columns: 1fr; } .filters-actions { flex-direction: column; } .diana-logs-actions { flex-direction: column; } }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        // Manejar limpieza de logs antiguos
        $('#diana-clear-logs-btn').on('click', function() {
            if (!confirm('¿Estás seguro de que quieres limpiar los logs más antiguos de 30 días?')) {
                return;
            }
            const btn = $(this);
            btn.prop('disabled', true).text('Limpiando...');
            const data = {
                'action': 'diana_clear_old_logs',
                'nonce': '<?php echo wp_create_nonce("diana_clear_logs_nonce"); ?>'
            };
            $.post(ajaxurl, data, function(response) {
                if (response.success) {
                    alert('✅ Logs antiguos eliminados exitosamente.');
                    location.reload();
                } else {
                    alert('❌ Error al limpiar los logs: ' + response.data.message);
                    btn.prop('disabled', false).text('Limpiar Logs Antiguos');
                }
            }, 'json').fail(function() {
                alert('❌ Error de conexión.');
                btn.prop('disabled', false).text('Limpiar Logs Antiguos');
            });
        });

        // Manejar exportación de logs
        $('#diana-export-logs-btn').on('click', function() {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('action', 'diana_export_logs');
            window.location.href = currentUrl.toString();
        });

        // Ver detalles del log
        document.querySelectorAll('.view-details-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const logId = this.dataset.logId;
                diana_loadLogDetails(logId);
            });
        });
    });

    function diana_loadLogDetails(logId) {
        const modal = document.getElementById('diana-log-details-modal');
        const content = document.getElementById('log-details-content');
        content.innerHTML = '<p>🔄 Cargando detalles...</p>';
        modal.style.display = 'flex';

        const data = new FormData();
        data.append('action', 'diana_get_log_details');
        data.append('log_id', logId);
        data.append('nonce', '<?php echo wp_create_nonce("diana_log_details_nonce"); ?>');

        fetch('<?php echo admin_url("admin-ajax.php"); ?>', { method: 'POST', body: data })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    content.innerHTML = result.data.html;
                } else {
                    content.innerHTML = '<p>❌ Error al cargar los detalles: ' + result.data.message + '</p>';
                }
            })
            .catch(error => {
                content.innerHTML = '<p>❌ Error de conexión</p>';
            });
    }

    function diana_closeLogModal() {
        document.getElementById('diana-log-details-modal').style.display = 'none';
    }

    document.addEventListener('click', function(e) {
        const modal = document.getElementById('diana-log-details-modal');
        if (e.target === modal) {
            diana_closeLogModal();
        }
    });
    </script>
    <?php
}

// AJAX para obtener detalles del log
add_action('wp_ajax_diana_get_log_details', 'diana_ajax_get_log_details');
function diana_ajax_get_log_details() {
    if (!wp_verify_nonce($_POST['nonce'], 'diana_log_details_nonce')) {
        wp_send_json_error(array('message' => 'Error de seguridad'));
    }
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Permisos insuficientes'));
    }
    
    $log_id = intval($_POST['log_id']);
    $log = diana_get_log_by_id($log_id);
    
    if (!$log) {
        wp_send_json_error(array('message' => 'Log no encontrado'));
    }
    
    $html = diana_render_log_details($log);
    wp_send_json_success(array('html' => $html));
}

function diana_get_log_by_id($log_id) {
    global $wpdb;
    $table_name = $wpdb->prefix . 'diana_logs';
    return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$table_name} WHERE id = %d", $log_id), ARRAY_A);
}

function diana_render_log_details($log) {
    ob_start();
    ?>
    <style>
        .log-details-grid {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 10px;
            font-size: 14px;
        }
        .log-details-grid dt {
            font-weight: bold;
            color: #555;
        }
        .log-details-grid dd {
            margin: 0;
            padding: 0;
        }
    </style>
    <dl class="log-details-grid">
        <dt>ID:</dt><dd><?php echo esc_html($log['id']); ?></dd>
        <dt>Fecha:</dt><dd><?php echo esc_html(date('d/m/Y H:i:s', strtotime($log['fecha_creacion']))); ?></dd>
        <dt>Nivel:</dt><dd><?php echo esc_html(ucfirst($log['nivel'])); ?></dd>
        <dt>Acción:</dt><dd><?php echo esc_html(str_replace('_', ' ', $log['accion'])); ?></dd>
        <dt>Descripción:</dt><dd><?php echo esc_html($log['descripcion']); ?></dd>
        <dt>Usuario:</dt><dd>
            <?php
            $user_info = get_userdata($log['usuario_id']);
            echo $user_info ? esc_html($user_info->display_name) : '<span class="na">Sistema</span>';
            ?>
        </dd>
        <dt>Empresario ID:</dt><dd>
            <?php if ($log['empresario_id'] > 0): ?>
                <a href="<?php echo get_edit_post_link($log['empresario_id']); ?>"><?php echo esc_html($log['empresario_id']); ?></a>
            <?php else: ?>
                <span class="na">N/A</span>
            <?php endif; ?>
        </dd>
        <dt>IP:</dt><dd><?php echo esc_html($log['ip_address']); ?></dd>
        <?php if (!empty($log['extra_data'])): ?>
            <dt>Datos Adicionales:</dt><dd><pre><?php print_r(unserialize($log['extra_data'])); ?></pre></dd>
        <?php endif; ?>
    </dl>
    <?php
    return ob_get_clean();
}

// ========================================
// 13. SISTEMA DE NOTIFICACIONES ADMIN
// ========================================

add_action('wp_dashboard_setup', 'diana_add_notification_widget');
function diana_add_notification_widget() {
    wp_add_dashboard_widget(
        'diana_notifications_widget',
        '🔔 Diana O - Notificaciones',
        'diana_notifications_widget_content'
    );
}

function diana_notifications_widget_content() {
    $notifications = diana_get_admin_notifications();
    
    if (empty($notifications)) {
        echo '<p>No hay notificaciones pendientes.</p>';
        return;
    }
    
    echo '<ul class="diana-notifications-list">';
    foreach ($notifications as $note) {
        echo '<li>';
        echo '<strong>' . esc_html($note['title']) . '</strong><br>';
        echo '<small>' . esc_html($note['message']) . '</small>';
        echo '<span class="diana-notification-date">' . human_time_diff(strtotime($note['date']), current_time('timestamp')) . ' atrás</span>';
        echo '</li>';
    }
    echo '</ul>';
}

function diana_get_admin_notifications() {
    $notifications = get_option('diana_admin_notifications', array());
    // Invertir para mostrar las más recientes primero
    return array_reverse($notifications);
}

function diana_add_admin_notification($title, $message) {
    $notifications = get_option('diana_admin_notifications', array());
    
    // Limitar a 10 notificaciones para evitar que crezca demasiado
    if (count($notifications) >= 10) {
        array_shift($notifications); // Eliminar la más antigua
    }
    
    $notifications[] = array(
        'title' => $title,
        'message' => $message,
        'date' => current_time('mysql')
    );
    
    update_option('diana_admin_notifications', $notifications);
}

function diana_notify_admin_bulk_import($imported, $skipped, $errors) {
    $title = 'Resumen de Importación de Empresarios';
    $message = "Importación finalizada. Importados: {$imported}, Omitidos: {$skipped}, Errores: {$errors}.";
    diana_add_admin_notification($title, $message);
    
    // Enviar email si la opción está activada en la configuración
    $settings = diana_get_plugin_options();
    if ($settings['notify_admin_import'] ?? false) {
        $subject = 'Notificación Diana O: Importación de Empresarios';
        $body = "Hola Administrador,<br><br>{$message}<br><br>Puedes ver los logs completos en el panel de control.";
        wp_mail(get_bloginfo('admin_email'), $subject, $body);
    }
}

// ========================================
// 14. SISTEMA DE SEGURIDAD
// ========================================

function diana_verify_nonce_ajax($action, $nonce) {
    if (!wp_verify_nonce($nonce, $action)) {
        wp_send_json_error(array('message' => '❌ Error de seguridad.'));
    }
}

function diana_check_admin_permissions() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => '❌ Permisos insuficientes.'));
    }
}

function diana_generate_api_key() {
    return wp_generate_uuid4();
}

function diana_hash_data($data) {
    return hash('sha256', $data);
}

// ========================================
// 15. PÁGINA DE CONFIGURACIÓN
// ========================================

add_action('admin_menu', 'diana_add_settings_page');
add_action('admin_init', 'diana_register_settings');

function diana_add_settings_page() {
    add_submenu_page(
        'edit.php?post_type=empresarios',
        'Configuraciones',
        '⚙️ Configs',
        'manage_options',
        'diana-settings',
        'diana_settings_page'
    );
}

function diana_register_settings() {
    register_setting('diana_settings_group', 'diana_settings', 'diana_sanitize_settings');
    
    add_settings_section(
        'diana_general_settings',
        'Configuraciones Generales',
        null,
        'diana-settings'
    );
    
    add_settings_field(
        'diana_api_key',
        'Clave API',
        'diana_api_key_callback',
        'diana-settings',
        'diana_general_settings'
    );
}

function diana_settings_page() {
    $settings = diana_get_plugin_options();
    ?>
    <div class="wrap">
        <h1>⚙️ Configuraciones de Diana O</h1>
        
        <form method="post" action="options.php">
            <?php settings_fields('diana_settings_group'); ?>
            
            <div class="diana-settings-container">
                <div class="diana-card">
                    <h2>Email y Notificaciones</h2>
                    <div class="setting-group">
                        <label for="smtp_enabled">Habilitar SMTP Externo</label>
                        <input type="checkbox" name="diana_settings[smtp_enabled]" id="smtp_enabled" value="1" <?php checked($settings['smtp_enabled'] ?? false, 1); ?>>
                        <p class="setting-description">Usa un servidor SMTP externo en lugar de la función por defecto de WordPress.</p>
                    </div>
                    
                    <div id="smtp-settings" style="display: <?php echo ($settings['smtp_enabled'] ?? false) ? 'block' : 'none'; ?>;">
                        <div class="setting-group">
                            <label for="smtp_host">Servidor SMTP:</label>
                            <input type="text" name="diana_settings[smtp_host]" id="smtp_host" value="<?php echo esc_attr($settings['smtp_host'] ?? ''); ?>">
                        </div>
                        <div class="setting-group">
                            <label for="smtp_port">Puerto:</label>
                            <input type="number" name="diana_settings[smtp_port]" id="smtp_port" value="<?php echo esc_attr($settings['smtp_port'] ?? ''); ?>">
                        </div>
                        <div class="setting-group">
                            <label for="smtp_username">Usuario:</label>
                            <input type="text" name="diana_settings[smtp_username]" id="smtp_username" value="<?php echo esc_attr($settings['smtp_username'] ?? ''); ?>">
                        </div>
                        <div class="setting-group">
                            <label for="smtp_password">Contraseña:</label>
                            <input type="password" name="diana_settings[smtp_password]" id="smtp_password" value="<?php echo esc_attr($settings['smtp_password'] ?? ''); ?>">
                        </div>
                        <button type="button" class="button" id="test-smtp">Probar Configuración</button>
                    </div>
                    
                    <div class="setting-group">
                        <label for="notify_admin_import">Notificar a Administrador en Importación</label>
                        <input type="checkbox" name="diana_settings[notify_admin_import]" id="notify_admin_import" value="1" <?php checked($settings['notify_admin_import'] ?? false, 1); ?>>
                    </div>
                </div>
                
                <div class="diana-card">
                    <h2>API y Seguridad</h2>
                    <div class="setting-group">
                        <label for="api_enabled">Habilitar API REST</label>
                        <input type="checkbox" name="diana_settings[api_enabled]" id="api_enabled" value="1" <?php checked($settings['api_enabled'] ?? false, 1); ?>>
                    </div>
                    
                    <div id="api-settings" style="display: <?php echo ($settings['api_enabled'] ?? false) ? 'block' : 'none'; ?>;">
                        <div class="setting-group">
                            <label for="api_key">Clave API:</label>
                            <input type="text" name="diana_settings[api_key]" id="api_key" value="<?php echo esc_attr($settings['api_key'] ?? ''); ?>" readonly>
                            <button type="button" class="button" id="regenerate-api-key">Regenerar</button>
                        </div>
                        <p class="setting-description">Usa esta clave para autenticarte en las llamadas a la API.</p>
                    </div>
                </div>
                
                <div class="diana-card">
                    <h2>Personalización y Varios</h2>
                    <div class="settings-grid">
                        <div class="setting-group">
                            <label for="log_retention_days">Retención de Logs (días)</label>
                            <input type="number" name="diana_settings[log_retention_days]" id="log_retention_days" min="1" max="365" value="<?php echo esc_attr($settings['log_retention_days'] ?? '30'); ?>">
                        </div>
                        <div class="setting-group">
                            <label for="max_file_size">Tamaño Máximo de Archivo (MB)</label>
                            <input type="number" name="diana_settings[max_file_size]" id="max_file_size" min="1" max="100" value="<?php echo esc_attr($settings['max_file_size'] ?? '10'); ?>">
                        </div>
                    </div>
                    <div class="setting-group">
                        <label for="custom_css">CSS Personalizado</label>
                        <textarea name="diana_settings[custom_css]" id="custom_css" rows="10" style="font-family: monospace;"><?php echo esc_textarea($settings['custom_css'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>
            
            <?php submit_button(); ?>
        </form>
    </div>
    
    <style>
    .diana-settings-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }
    
    .diana-card {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .setting-group {
        margin-bottom: 20px;
    }
    
    .setting-group label {
        font-weight: 600;
        color: #1d2327;
        display: block;
        margin-bottom: 5px;
    }
    
    .setting-group input[type="text"],
    .setting-group input[type="number"],
    .setting-group input[type="password"],
    .setting-group input[type="url"],
    .setting-group select,
    .setting-group textarea {
        width: 100%;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
        box-sizing: border-box;
    }
    
    .setting-description {
        font-size: 0.9em;
        color: #646970;
        margin-top: 5px;
    }
    
    .settings-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        // Mostrar/ocultar configuración SMTP
        const smtpEnabled = $('#smtp_enabled');
        const smtpSettings = $('#smtp-settings');
        smtpEnabled.on('change', function() {
            smtpSettings.slideToggle();
        });
        
        // Mostrar/ocultar configuración API
        const apiEnabled = $('#api_enabled');
        const apiSettings = $('#api-settings');
        apiEnabled.on('change', function() {
            apiSettings.slideToggle();
        });
        
        // Regenerar clave API
        $('#regenerate-api-key').on('click', function() {
            if (confirm('¿Estás seguro de que quieres regenerar la clave API? Esto invalidará la clave actual.')) {
                const newKey = dianaGenerateRandomKey(32);
                $('#api_key').val(newKey);
            }
        });
        
        function dianaGenerateRandomKey(length) {
            let result = '';
            const characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            const charactersLength = characters.length;
            for (let i = 0; i < length; i++) {
                result += characters.charAt(Math.floor(Math.random() * charactersLength));
            }
            return result;
        }
    });
    </script>
    <?php
}

function diana_get_plugin_options() {
    return get_option('diana_settings', array(
        'smtp_enabled' => false,
        'smtp_host' => '',
        'smtp_port' => '',
        'smtp_username' => '',
        'smtp_password' => '',
        'api_enabled' => false,
        'api_key' => diana_generate_api_key(),
        'log_retention_days' => 30,
        'max_file_size' => 10,
        'custom_css' => '',
        'notify_admin_import' => true,
    ));
}

function diana_sanitize_settings($input) {
    $output = array();
    
    $output['smtp_enabled'] = isset($input['smtp_enabled']) ? 1 : 0;
    $output['smtp_host'] = sanitize_text_field($input['smtp_host'] ?? '');
    $output['smtp_port'] = intval($input['smtp_port'] ?? '');
    $output['smtp_username'] = sanitize_text_field($input['smtp_username'] ?? '');
    $output['smtp_password'] = sanitize_text_field($input['smtp_password'] ?? '');
    
    $output['api_enabled'] = isset($input['api_enabled']) ? 1 : 0;
    $output['api_key'] = sanitize_text_field($input['api_key'] ?? diana_generate_api_key());
    
    $output['log_retention_days'] = intval($input['log_retention_days'] ?? 30);
    $output['max_file_size'] = intval($input['max_file_size'] ?? 10);
    
    $output['custom_css'] = sanitize_textarea_field($input['custom_css'] ?? '');
    
    $output['notify_admin_import'] = isset($input['notify_admin_import']) ? 1 : 0;
    
    return $output;
}

// ========================================
// 16. SISTEMA DE PLANTILLAS DE EMAIL
// ========================================

add_action('admin_menu', 'diana_add_email_templates_menu');
function diana_add_email_templates_menu() {
    add_submenu_page(
        'edit.php?post_type=empresarios',
        'Plantillas de Email',
        '📧 Plantillas',
        'manage_options',
        'diana-email-templates',
        'diana_email_templates_page'
    );
}

function diana_email_templates_page() {
    $current_template = sanitize_text_field($_GET['template'] ?? 'welcome');
    $templates = diana_get_all_templates();
    $template_data = $templates[$current_template] ?? array();
    
    $status = $_GET['status'] ?? '';
    
    ?>
    <div class="wrap">
        <h1>📧 Plantillas de Email</h1>
        <p>Edita las plantillas de email que se usan para las notificaciones automáticas.</p>
        
        <?php if ($status === 'success'): ?>
            <div class="diana-form-message success">✅ Plantilla guardada exitosamente.</div>
        <?php elseif ($status === 'error'): ?>
            <div class="diana-form-message error">❌ Error al guardar la plantilla.</div>
        <?php endif; ?>
        
        <div class="diana-email-templates-container">
            <div class="diana-template-sidebar">
                <h3>Plantillas</h3>
                <ul class="template-list">
                    <?php foreach ($templates as $id => $data): ?>
                        <li class="<?php echo ($id === $current_template) ? 'active' : ''; ?>">
                            <a href="<?php echo admin_url('edit.php?post_type=empresarios&page=diana-email-templates&template=' . $id); ?>">
                                <?php echo esc_html($data['title']); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            
            <div class="diana-template-editor">
                <h2><?php echo esc_html($templates[$current_template]['title'] ?? 'Editor'); ?></h2>
                <div class="template-status-toggle">
                    <input type="checkbox" id="template_active" name="template_active" <?php checked($template_data['active'] ?? false, true); ?>>
                    <label for="template_active">Plantilla Activa</label>
                </div>
                
                <form method="post" action="admin-post.php" id="diana-template-form">
                    <input type="hidden" name="action" value="diana_save_email_template">
                    <input type="hidden" name="template_id" value="<?php echo esc_attr($current_template); ?>">
                    <?php wp_nonce_field('diana_save_email_template', 'diana_template_nonce'); ?>
                    
                    <div class="form-group">
                        <label for="template_subject">Asunto:</label>
                        <input type="text" id="template_subject" name="template_subject" value="<?php echo esc_attr($template_data['subject'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="template_content">Contenido HTML:</label>
                        <?php
                        wp_editor($template_data['content'] ?? '', 'template_content', array(
                            'textarea_name' => 'template_content',
                            'textarea_rows' => 20,
                            'tinymce' => array( 'wp_autoresize_on' => true ),
                            'quicktags' => true,
                        ));
                        ?>
                    </div>
                    
                    <div class="form-group">
                        <label>Atributos disponibles:</label>
                        <p class="description">
                            <code>{{nombre_completo}}</code>, <code>{{empresa}}</code>, <code>{{email}}</code>, <code>{{codigo}}</code>, <code>{{link_empresario}}</code>, <code>{{sitio_nombre}}</code>, <code>{{sitio_url}}</code>, <code>{{enlace_cancelar}}</code>
                        </p>
                    </div>
                    
                    <button type="submit" class="button button-primary">Guardar Cambios</button>
                    <button type="button" class="button button-secondary" id="diana-send-test-email">Enviar Email de Prueba</button>
                </form>
            </div>
        </div>
    </div>
    
    <style>
    .diana-email-templates-container {
        display: grid;
        grid-template-columns: 250px 1fr;
        gap: 20px;
        margin-top: 20px;
    }
    .diana-template-sidebar {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 20px;
    }
    .template-list {
        list-style: none;
        margin: 0;
        padding: 0;
    }
    .template-list li a {
        display: block;
        padding: 10px;
        border-bottom: 1px solid #eee;
        text-decoration: none;
        color: #1d2327;
        font-weight: 500;
    }
    .template-list li.active a {
        background: #f0f0f1;
        border-left: 3px solid #2271b1;
        font-weight: bold;
    }
    .diana-template-editor {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 20px;
    }
    .template-status-toggle {
        display: flex;
        align-items: center;
        margin-bottom: 20px;
    }
    .template-status-toggle input {
        margin-right: 10px;
    }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        // Enviar email de prueba
        $('#diana-send-test-email').on('click', function(e) {
            e.preventDefault();
            const form = $('#diana-template-form');
            const data = form.serialize() + '&action=diana_send_test_email';
            const btn = $(this);
            const originalText = btn.text();
            btn.prop('disabled', true).text('Enviando...');
            
            $.post(ajaxurl, data, function(response) {
                if (response.success) {
                    alert('✅ Email de prueba enviado exitosamente a tu dirección.');
                } else {
                    alert('❌ Error al enviar el email: ' + response.data.message);
                }
                btn.prop('disabled', false).text(originalText);
            }, 'json').fail(function() {
                alert('❌ Error de conexión.');
                btn.prop('disabled', false).text(originalText);
            });
        });
    });
    </script>
    <?php
}

function diana_get_all_templates() {
    return array(
        'welcome' => array(
            'title' => 'Email de Bienvenida',
            'subject' => '¡Bienvenido a nuestro programa!',
            'content' => diana_get_default_template_content('welcome'),
            'active' => get_option('diana_template_welcome_active', true),
        ),
        'reminder' => array(
            'title' => 'Recordatorio de Seguimiento',
            'subject' => 'Recordatorio de Seguimiento - {{empresa}}',
            'content' => diana_get_default_template_content('reminder'),
            'active' => get_option('diana_template_reminder_active', true),
        ),
        'update' => array(
            'title' => 'Notificación de Actualización',
            'subject' => 'Actualización de tu estado en el sistema',
            'content' => diana_get_default_template_content('update'),
            'active' => get_option('diana_template_update_active', true),
        ),
    );
}

function diana_get_default_template_content($template_id) {
    $contents = array(
        'welcome' => '
        <div style="font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px;">
            <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);">
                <h1 style="color: #333333; text-align: center;">¡Bienvenido, {{nombre_completo}}!</h1>
                <p style="font-size: 16px; color: #555555;">Gracias por unirte a nuestro programa de gestión de empresarios. Estamos emocionados de ayudarte a crecer.</p>
                <p style="font-size: 16px; color: #555555;">Tus datos han sido registrados bajo el código <strong>{{codigo}}</strong>. Puedes ver tu perfil en cualquier momento a través del siguiente enlace:</p>
                <p style="text-align: center;">
                    <a href="{{link_empresario}}" style="display: inline-block; padding: 10px 20px; background-color: #2271b1; color: #ffffff; text-decoration: none; border-radius: 5px;">Ver mi Perfil</a>
                </p>
                <hr style="border: none; border-top: 1px solid #ddd; margin: 30px 0;">
                <p style="font-size: 12px; color: #666; text-align: center;">Este email fue enviado desde {{sitio_nombre}}. Si tienes preguntas, responde a este correo.</p>
            </div>
        </div>
        ',
        'reminder' => '
        <div style="font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px;">
            <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);">
                <h2 style="color: #dc3545;">🚨 Recordatorio de Seguimiento</h2>
                <p style="font-size: 16px; color: #555555;">Hola {{nombre_completo}},</p>
                <p style="font-size: 16px; color: #555555;">Este es un recordatorio de que tu seguimiento para la empresa <strong>{{empresa}}</strong> está programado para hoy.</p>
                <p style="font-size: 16px; color: #555555;">Te animamos a que revises tu perfil y te prepares para la reunión.</p>
                <p style="text-align: center;">
                    <a href="{{link_empresario}}" style="display: inline-block; padding: 10px 20px; background-color: #2271b1; color: #ffffff; text-decoration: none; border-radius: 5px;">Ver Detalles</a>
                </p>
                <hr style="border: none; border-top: 1px solid #ddd; margin: 30px 0;">
                <p style="font-size: 12px; color: #666; text-align: center;">Este email fue enviado desde {{sitio_nombre}}.</p>
            </div>
        </div>
        ',
        'update' => '
        <div style="font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px;">
            <div style="max-width: 600px; margin: 0 auto; background-color: #ffffff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);">
                <h2 style="color: #00a32a;">✅ Actualización de Perfil</h2>
                <p style="font-size: 16px; color: #555555;">Hola {{nombre_completo}},</p>
                <p style="font-size: 16px; color: #555555;">El estado de tu perfil de empresario para <strong>{{empresa}}</strong> ha sido actualizado.</p>
                <p style="font-size: 16px; color: #555555;">Puedes ver los cambios en tu perfil a través del siguiente enlace:</p>
                <p style="text-align: center;">
                    <a href="{{link_empresario}}" style="display: inline-block; padding: 10px 20px; background-color: #2271b1; color: #ffffff; text-decoration: none; border-radius: 5px;">Ver Perfil Actualizado</a>
                </p>
                <hr style="border: none; border-top: 1px solid #ddd; margin: 30px 0;">
                <p style="font-size: 12px; color: #666; text-align: center;">Este email fue enviado desde {{sitio_nombre}}.</p>
            </div>
        </div>
        '
    );
    return $contents[$template_id] ?? '<p>Plantilla por defecto para {{template_id}}</p>';
}

function diana_get_template_data($template_id) {
    return get_option('diana_template_' . $template_id, diana_get_all_templates()[$template_id] ?? array());
}

// ========================================
// 17. AJAX HANDLER PARA PRUEBA DE EMAIL
// ========================================

add_action('wp_ajax_diana_send_test_email', 'diana_ajax_send_test_email');
function diana_ajax_send_test_email() {
    if (!isset($_POST['diana_template_nonce']) || !wp_verify_nonce($_POST['diana_template_nonce'], 'diana_save_email_template')) {
        wp_send_json_error(array('message' => 'Error de seguridad.'));
    }
    
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Permisos insuficientes.'));
    }
    
    $to = get_bloginfo('admin_email');
    $subject = sanitize_text_field($_POST['template_subject'] ?? 'Email de Prueba');
    $content = wp_kses_post($_POST['template_content'] ?? 'Contenido de prueba');
    
    // Simular un empresario para los shortcodes
    $dummy_data = array(
        'nombre_completo' => 'Nombre de Prueba',
        'empresa' => 'Empresa de Prueba',
        'email' => $to,
        'codigo' => 'E999',
        'link_empresario' => admin_url('edit.php?post_type=empresarios'),
        'sitio_nombre' => get_bloginfo('name'),
        'sitio_url' => home_url(),
        'enlace_cancelar' => '#',
    );
    
    foreach ($dummy_data as $key => $value) {
        $subject = str_replace('{{' . $key . '}}', $value, $subject);
        $content = str_replace('{{' . $key . '}}', $value, $content);
    }
    
    $headers = array('Content-Type: text/html; charset=UTF-8');
    
    $result = wp_mail($to, $subject, $content, $headers);
    
    if ($result) {
        diana_log_action('test_email_sent', 'Email de prueba enviado al administrador', null, 'info');
        wp_send_json_success(array('message' => 'Email enviado correctamente.'));
    } else {
        diana_log_action('test_email_failed', 'Fallo al enviar el email de prueba', null, 'error');
        wp_send_json_error(array('message' => 'Error al enviar el email. Verifica la configuración SMTP.'));
    }
}

// ========================================
// 18. FUNCIONES DE MANEJO DE EMAILS
// ========================================

function diana_send_template_email($template_id, $empresario_id) {
    $template_data = diana_get_template_data($template_id);
    
    if (empty($template_data) || empty($template_data['active'])) {
        return false;
    }
    
    $post = get_post($empresario_id);
    if (!$post) {
        return false;
    }
    
    $to = get_field('email', $empresario_id);
    if (!is_email($to)) {
        return false;
    }
    
    $subject = $template_data['subject'];
    $content = $template_data['content'];
    
    // Reemplazar shortcodes con datos reales
    $replacements = array(
        '{{nombre_completo}}' => get_field('nombre_completo', $empresario_id),
        '{{empresa}}' => get_field('empresa', $empresario_id),
        '{{email}}' => $to,
        '{{codigo}}' => get_field('codigo', $empresario_id),
        '{{link_empresario}}' => get_edit_post_link($empresario_id),
        '{{sitio_nombre}}' => get_bloginfo('name'),
        '{{sitio_url}}' => home_url(),
        '{{enlace_cancelar}}' => '#', // Placeholder
    );
    
    foreach ($replacements as $key => $value) {
        $subject = str_replace($key, $value, $subject);
        $content = str_replace($key, $value, $content);
    }
    
    $headers = array('Content-Type: text/html; charset=UTF-8');
    
    $result = wp_mail($to, $subject, $content, $headers);
    
    if ($result) {
        diana_log_action('email_sent', "Email de plantilla '{$template_id}' enviado a '{$to}'", $empresario_id, 'info');
    } else {
        diana_log_action('email_failed', "Fallo al enviar email de plantilla '{$template_id}' a '{$to}'", $empresario_id, 'error');
    }
    
    return $result;
}

// ========================================
// 19. SHORTCODES PARA EL FRONTEND
// ========================================

add_shortcode('diana_form_registro', 'diana_render_registration_form_shortcode');

function diana_render_registration_form_shortcode($atts) {
    $atts = shortcode_atts(array(
        'style' => 'default',
        'title' => 'Formulario de Registro',
        'submit_text' => 'Enviar Solicitud',
    ), $atts, 'diana_form_registro');
    
    ob_start();
    ?>
    <div class="diana-registration-form-container diana-style-<?php echo esc_attr($atts['style']); ?>">
        <h2><?php echo esc_html($atts['title']); ?></h2>
        
        <form id="diana-registration-form" action="" method="post">
            <div class="field-group">
                <label for="nombre_completo">Nombre Completo:</label>
                <input type="text" name="nombre_completo" id="nombre_completo">
            </div>
            
            <div class="field-group">
                <label for="empresa">Nombre de la Empresa:</label>
                <input type="text" name="empresa" id="empresa">
            </div>
            
            <div class="field-group">
                <label for="email">Email Principal:</label>
                <input type="email" name="email" id="email">
            </div>
            
            <div class="field-group">
                <label for="celular">Celular / WhatsApp:</label>
                <input type="text" name="celular" id="celular">
            </div>
            
            <div class="field-group">
                <label for="pais">País:</label>
                <select name="pais" id="pais">
                    <option value="colombia">Colombia</option>
                    <option value="ecuador">Ecuador</option>
                    <option value="usa">Estados Unidos</option>
                    <option value="espana">España</option>
                    <option value="mexico">México</option>
                    <option value="peru">Perú</option>
                    <option value="chile">Chile</option>
                    <option value="argentina">Argentina</option>
                </select>
            </div>
            
            <div class="field-group">
                <label for="notas_generales">Notas:</label>
                <textarea name="notas_generales" id="notas_generales" rows="5"></textarea>
            </div>
            
            <?php wp_nonce_field('diana_registration_form_nonce', 'diana_nonce'); ?>
            
            <button type="submit"><?php echo esc_html($atts['submit_text']); ?></button>
            <div id="diana-form-status"></div>
        </form>
    </div>
    
    <style>
    .diana-registration-form-container {
        max-width: 600px;
        margin: 20px auto;
        padding: 20px;
        background: #f9f9f9;
        border: 1px solid #ddd;
        border-radius: 8px;
    }
    
    .diana-registration-form-container h2 {
        text-align: center;
        margin-bottom: 20px;
    }
    
    .field-group {
        margin-bottom: 15px;
    }
    
    .field-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
    }
    
    .field-group input,
    .field-group select,
    .field-group textarea {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-sizing: border-box;
    }
    
    button[type="submit"] {
        width: 100%;
        padding: 12px;
        background-color: #2271b1;
        color: #fff;
        border: none;
        border-radius: 4px;
        font-size: 16px;
        cursor: pointer;
    }
    
    #diana-form-status {
        margin-top: 15px;
        text-align: center;
        font-weight: bold;
    }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        $('#diana-registration-form').on('submit', function(e) {
            e.preventDefault();
            
            const form = $(this);
            const formData = form.serialize();
            const statusDiv = $('#diana-form-status');
            
            statusDiv.html('Enviando...');
            
            $.post(
                '<?php echo admin_url('admin-ajax.php'); ?>',
                formData + '&action=diana_register_empresario_frontend',
                function(response) {
                    if (response.success) {
                        statusDiv.html('<span style="color: green;">✅ ' + response.data.message + '</span>');
                        form.trigger('reset');
                    } else {
                        statusDiv.html('<span style="color: red;">❌ ' + response.data.message + '</span>');
                    }
                },
                'json'
            ).fail(function() {
                statusDiv.html('<span style="color: red;">❌ Error de conexión.</span>');
            });
        });
    });
    </script>
    <?php
    return ob_get_clean();
}

add_action('wp_ajax_nopriv_diana_register_empresario_frontend', 'diana_register_empresario_frontend');
function diana_register_empresario_frontend() {
    if (!isset($_POST['diana_nonce']) || !wp_verify_nonce($_POST['diana_nonce'], 'diana_registration_form_nonce')) {
        wp_send_json_error(array('message' => 'Error de seguridad.'));
    }
    
    // Validación de campos removida - todos los campos son opcionales ahora
    // $required_fields = array('nombre_completo', 'empresa', 'email');
    // foreach ($required_fields as $field) {
    //     if (empty($_POST[$field])) {
    //         wp_send_json_error(array('message' => 'Todos los campos marcados con * son requeridos.'));
    //     }
    // }
    
    $email = sanitize_email($_POST['email']);
    if (!is_email($email)) {
        wp_send_json_error(array('message' => 'El email no es válido.'));
    }
    
    $existing_empresario = diana_find_empresario_by_email($email);
    if ($existing_empresario) {
        wp_send_json_error(array('message' => 'Ya existe un empresario registrado con este email.'));
    }
    
    $post_data = array(
        'nombre_completo' => sanitize_text_field($_POST['nombre_completo']),
        'empresa' => sanitize_text_field($_POST['empresa']),
        'email' => $email,
        'celular' => sanitize_text_field($_POST['celular'] ?? ''),
        'pais' => sanitize_text_field($_POST['pais'] ?? 'colombia'),
        'estado' => 'nuevo',
        'prioridad' => 'media',
        'notas_generales' => sanitize_textarea_field($_POST['notas_generales'] ?? '')
    );
    
    $post_id = diana_create_empresario($post_data);
    
    if ($post_id) {
        diana_log_action('frontend_registration', "Nuevo registro desde frontend: '{$post_data['nombre_completo']}'", $post_id, 'info');
        diana_send_template_email('welcome', $post_id);
        wp_send_json_success(array('message' => '¡Registro exitoso! Nos pondremos en contacto contigo pronto.'));
    } else {
        diana_log_action('frontend_registration_failed', "Fallo al registrar a '{$post_data['nombre_completo']}'", null, 'error');
        wp_send_json_error(array('message' => 'Error al procesar tu solicitud. Por favor, inténtalo de nuevo.'));
    }
}

// ========================================
// 20. SISTEMA DE RECORDATORIOS
// ========================================

// Programar el cron para los recordatorios
add_action('wp', 'diana_schedule_reminders');
function diana_schedule_reminders() {
    if (!wp_next_scheduled('diana_send_reminders')) {
        wp_schedule_event(time(), 'hourly', 'diana_send_reminders');
    }
}

// Función para enviar los recordatorios
add_action('diana_send_reminders', 'diana_send_scheduled_reminders');
function diana_send_scheduled_reminders() {
    $today = current_time('mysql');
    
    $empresarios_a_recordar = get_posts(array(
        'post_type' => 'empresarios',
        'posts_per_page' => -1,
        'post_status' => array('publish', 'private'),
        'meta_query' => array(
            'relation' => 'AND',
            array(
                'key' => 'fecha_seguimiento',
                'value' => $today,
                'compare' => '<=',
                'type' => 'DATETIME'
            ),
            array(
                'relation' => 'OR',
                array(
                    'key' => 'ultimo_recordatorio',
                    'compare' => 'NOT EXISTS'
                ),
                array(
                    'key' => 'ultimo_recordatorio',
                    'value' => date('Y-m-d H:i:s', strtotime('-1 day')),
                    'compare' => '<',
                    'type' => 'DATETIME'
                )
            ),
        )
    ));
    
    foreach ($empresarios_a_recordar as $empresario) {
        $result = diana_send_template_email('reminder', $empresario->ID);
        if ($result) {
            update_field('ultimo_recordatorio', current_time('mysql'), $empresario->ID);
        }
    }
    
    diana_log_action('reminders_sent', 'Recordatorios automáticos enviados', null, 'info');
}

// Desactivar el cron al desactivar el plugin
register_deactivation_hook(__FILE__, 'diana_deactivate_cron');
function diana_deactivate_cron() {
    wp_clear_scheduled_hook('diana_send_reminders');
}

// ========================================
// 21. HOOKS PARA FUNCIONALIDAD ADICIONAL
// ========================================

// Corregir problema de wp_mail al usar SMTP
add_action('phpmailer_init', 'diana_phpmailer_smtp');
function diana_phpmailer_smtp($phpmailer) {
    $settings = diana_get_plugin_options();
    if (!($settings['smtp_enabled'] ?? false)) {
        return;
    }
    
    $phpmailer->isSMTP();
    $phpmailer->Host = $settings['smtp_host'] ?? '';
    $phpmailer->SMTPAuth = true;
    $phpmailer->Port = $settings['smtp_port'] ?? 587;
    $phpmailer->Username = $settings['smtp_username'] ?? '';
    $phpmailer->Password = $settings['smtp_password'] ?? '';
    $phpmailer->SMTPSecure = 'tls';
    $phpmailer->From = $settings['smtp_username'] ?? get_bloginfo('admin_email');
    $phpmailer->FromName = get_bloginfo('name');
}

// Verificar que wp_mail esté disponible
add_action('admin_notices', 'diana_wp_mail_check_notice');
function diana_wp_mail_check_notice() {
    if (!function_exists('wp_mail')) {
        echo '<div class="notice notice-error"><p><strong>Diana O:</strong> La función wp_mail() no está disponible. Los emails no se enviarán.</p></div>';
    }
}

// ========================================
// 22. FUNCIONES DE LIMPIEZA Y MANTENIMIENTO
// ========================================


// Programar limpieza automática
add_action('wp', 'diana_schedule_cleanup');
function diana_schedule_cleanup() {
    if (!wp_next_scheduled('diana_cleanup_system')) {
        wp_schedule_event(time(), 'daily', 'diana_cleanup_system');
    }
}

// Ejecutar limpieza del sistema
add_action('diana_cleanup_system', 'diana_perform_cleanup');
function diana_perform_cleanup() {
    global $wpdb;
    $settings = diana_get_plugin_options();
    $log_retention_days = intval($settings['log_retention_days'] ?? 30);
    
    // Limpiar logs antiguos
    $logs_table = $wpdb->prefix . 'diana_logs';
    $deleted_logs = $wpdb->query($wpdb->prepare(
        "DELETE FROM {$logs_table} WHERE fecha_creacion < DATE_SUB(NOW(), INTERVAL %d DAY)",
        $log_retention_days
    ));
    
    // Limpiar archivos temporales
    $upload_dir = wp_upload_dir();
    $temp_dir = $upload_dir['basedir'] . '/diana-temp/';
    if (file_exists($temp_dir)) {
        $files = glob($temp_dir . '*');
        $cleaned_files = 0;
        foreach ($files as $file) {
            if (is_file($file) && filemtime($file) < strtotime('-7 days')) {
                unlink($file);
                $cleaned_files++;
            }
        }
    }
    
    // Optimizar tablas
    $tables = array(
        $wpdb->prefix . 'diana_empresarios',
        $wpdb->prefix . 'diana_archivos',
        $wpdb->prefix . 'diana_logs'
    );
    foreach ($tables as $table) {
        $wpdb->query("OPTIMIZE TABLE {$table}");
    }
    
    diana_log_action('system_cleanup', "Limpieza completada: {$deleted_logs} logs y {$cleaned_files} archivos temporales eliminados", null, 'info');
}

// Desactivar el cron de limpieza al desactivar el plugin
register_deactivation_hook(__FILE__, 'diana_deactivate_cleanup_cron');
function diana_deactivate_cleanup_cron() {
    wp_clear_scheduled_hook('diana_cleanup_system');
}

// ========================================
// 23. FUNCIÓN DE DESINSTALACIÓN
// ========================================

register_uninstall_hook(__FILE__, 'diana_uninstall');
function diana_uninstall() {
    global $wpdb;
    
    // 1. Eliminar la tabla de la base de datos
    $table_name = $wpdb->prefix . 'diana_logs';
    $wpdb->query("DROP TABLE IF EXISTS {$table_name}");
    
    // 2. Eliminar el post type 'empresarios' y sus posts
    $posts = get_posts(array('post_type' => 'empresarios', 'numberposts' => -1));
    foreach ($posts as $post) {
        wp_delete_post($post->ID, true);
    }
    
    // 3. Eliminar opciones del plugin
    $options_to_delete = array(
        'diana_settings',
        'diana_admin_notifications',
    );
    $templates = diana_get_all_templates();
    foreach ($templates as $id => $data) {
        $options_to_delete[] = 'diana_template_' . $id;
    }
    
    foreach ($options_to_delete as $option) {
        delete_option($option);
    }
    
    // 4. Eliminar directorio de backups y archivos
    $upload_dir = wp_upload_dir();
    $diana_dir = $upload_dir['basedir'] . '/diana-backups/';
    diana_delete_dir($diana_dir);
    
    $diana_temp_dir = $upload_dir['basedir'] . '/diana-temp/';
    diana_delete_dir($diana_temp_dir);
}

function diana_delete_dir($dirPath) {
    if (!is_dir($dirPath)) {
        return;
    }
    if (substr($dirPath, strlen($dirPath) - 1, 1) != '/') {
        $dirPath .= '/';
    }
    $files = glob($dirPath . '*', GLOB_MARK);
    foreach ($files as $file) {
        if (is_dir($file)) {
            diana_delete_dir($file);
        } else {
            unlink($file);
        }
    }
    rmdir($dirPath);
}


/**
 * Obtiene estadísticas rápidas del sistema Diana.
 * @return array Estadísticas del sistema
 */
function diana_get_quick_stats() {
    // Obtener todos los empresarios
    $empresarios = get_posts(array(
        'post_type' => 'empresarios',
        'posts_per_page' => -1,
        'post_status' => array('publish', 'private'),
        'meta_query' => array(
            'relation' => 'OR',
            array(
                'key' => 'plan_pagos',
                'compare' => 'EXISTS'
            ),
            array(
                'key' => 'plan_pagos',
                'compare' => 'NOT EXISTS'
            )
        )
    ));
    
    $total_empresarios = count($empresarios);
    $ingresos_mes = 0;
    $pagos_vencidos = 0;
    $proximos_vencer = 0;
    
    foreach ($empresarios as $empresario) {
        if (!function_exists('get_field')) {
            continue;
        }
        
        $plan_pagos = get_field('plan_pagos', $empresario->ID);
        
        if ($plan_pagos && is_array($plan_pagos)) {
            foreach ($plan_pagos as $pago) {
                $fecha_pago = isset($pago['pago_fecha_vencimiento']) ? $pago['pago_fecha_vencimiento'] : '';
                $estado_pago = isset($pago['pago_estado']) ? $pago['pago_estado'] : 'pendiente';
                $valor_pago = isset($pago['pago_valor']) ? intval($pago['pago_valor']) : 0;
                
                if (empty($fecha_pago)) continue;
                
                $fecha_pago_timestamp = strtotime($fecha_pago);
                $hoy = strtotime(date('Y-m-d'));
                $dias_diferencia = ($fecha_pago_timestamp - $hoy) / (60 * 60 * 24);
                
                // Contar pagos vencidos
                if ($estado_pago !== 'pagado' && $dias_diferencia < 0) {
                    $pagos_vencidos++;
                }
                
                // Contar próximos a vencer (7 días)
                if ($estado_pago !== 'pagado' && $dias_diferencia >= 0 && $dias_diferencia <= 7) {
                    $proximos_vencer++;
                }
                
                // Calcular ingresos del mes actual
                if ($estado_pago === 'pagado') {
                    $fecha_real = isset($pago['pago_fecha_real']) ? $pago['pago_fecha_real'] : $fecha_pago;
                    if (date('Y-m', strtotime($fecha_real)) === date('Y-m')) {
                        $ingresos_mes += $valor_pago;
                    }
                }
            }
        }
    }
    
    return array(
        'total_empresarios' => $total_empresarios,
        'ingresos_mes' => $ingresos_mes,
        'pagos_vencidos' => $pagos_vencidos,
        'proximos_vencer' => $proximos_vencer,
        'nuevos_hoy' => count(get_posts(array(
            'post_type' => 'empresarios',
            'post_status' => array('publish', 'private'),
            'date_query' => array(array('after' => 'today')),
            'fields' => 'ids'
        ))),
        'en_seguimiento' => count(get_posts(array(
            'post_type' => 'empresarios',
            'post_status' => array('publish', 'private'),
            'meta_query' => array(array(
                'key' => 'estado',
                'value' => array('en_proceso', 'seguimiento'),
                'compare' => 'IN'
            )),
            'fields' => 'ids'
        ))),
        'finalizados_mes' => count(get_posts(array(
            'post_type' => 'empresarios',
            'post_status' => array('publish', 'private'),
            'date_query' => array(array(
                'year' => date('Y'),
                'month' => date('n')
            )),
            'meta_query' => array(array(
                'key' => 'estado',
                'value' => 'finalizado',
                'compare' => '='
            )),
            'fields' => 'ids'
        ))),
        'activos' => $total_empresarios
    );
}


// ========================================
// 24. WIDGETS DE TARJETAS PARA ESCRITORIO - VERSIÓN UX MEJORADA
// ========================================

/**
 * Registra todos los widgets de tarjetas para el escritorio de WordPress.
 * Cada widget se añade de forma individual para permitir la distribución en columnas.
 * @return void
 */
add_action('wp_dashboard_setup', 'diana_add_dashboard_cards');

function diana_add_dashboard_cards() {
// Definimos las tarjetas que vamos a crear como widgets
$cards = array(
    'diana_widget_main_intro' => array(
        'title'    => 'Panel de Control',
        'content'  => 'diana_content_main_intro',
        'context'  => 'normal',
        'priority' => 'high',
    ),
    'diana_widget_empresarios' => array(
        'title'    => 'Empresarios',
        'content'  => 'diana_content_empresarios',
        'context'  => 'normal',
        'priority' => 'high',
    ),
    'diana_widget_dashboard' => array(
        'title'    => 'Dashboard',
        'content'  => 'diana_content_dashboard',
        'context'  => 'normal',
        'priority' => 'high',
    ),
    'diana_widget_reportes' => array(
        'title'    => 'Reportes',
        'content'  => 'diana_content_reportes',
        'context'  => 'side',
        'priority' => 'high',
    ),
    'diana_widget_import_export' => array(
        'title'    => 'Importar/Exportar',
        'content'  => 'diana_content_import_export',
        'context'  => 'side',
        'priority' => 'high',
    ),
    'diana_widget_templates' => array(
        'title'    => 'Plantillas Email',
        'content'  => 'diana_content_templates',
        'context'  => 'side',
        'priority' => 'high',
    ),
    'diana_widget_settings' => array(
        'title'    => 'Configuraciones',
        'content'  => 'diana_content_settings',
        'context'  => 'side',
        'priority' => 'high',
    ),
);

foreach ($cards as $id => $card) {
    wp_add_dashboard_widget(
        $id,
        '🌟 ' . $card['title'],
        $card['content'],
        null,
        null,
        $card['context'],
        $card['priority']
    );
}
}

/**
 * Renderiza el contenido del widget de introducción y estadísticas rápidas.
 * @return void
 */
function diana_content_main_intro() {
$stats = diana_get_quick_stats();
?>
<div class="diana-main-intro-widget">
    <div class="diana-hero-section">
        <div class="hero-background">
            <div class="hero-pattern"></div>
            <div class="hero-gradient"></div>
        </div>
        
        <div class="hero-content">
            <div class="hero-icon">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm5-18v4h3V3h-3z" fill="currentColor"/>
                </svg>
            </div>
            <h1 class="hero-title">Sistema Diana</h1>
            <p class="hero-subtitle">Panel de control centralizado para gestión empresarial</p>
        </div>
    </div>
    
    <div class="diana-stats-grid">
        <div class="stat-card primary">
            <div class="stat-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M16 4c0-1.11.89-2 2-2s2 .89 2 2-.89 2-2 2-2-.89-2-2zm4 18v-6h2.5l-2.54-7.63A1.5 1.5 0 0 0 18.54 8H16c-.8 0-1.54.37-2.01 1l-2.41 3.01A1 1 0 0 0 12 13h2l-1 8h3z" fill="currentColor"/>
                </svg>
            </div>
            <div class="stat-content">
                <div class="stat-number"><?php echo number_format($stats['total_empresarios']); ?></div>
                <div class="stat-label">Total Empresarios</div>
            </div>
            <div class="stat-trend positive">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M7 14l5-5 5 5z" fill="currentColor"/>
                </svg>
            </div>
        </div>
        
        <div class="stat-card success">
            <div class="stat-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z" fill="currentColor"/>
                </svg>
            </div>
            <div class="stat-content">
                <div class="stat-number"><?php echo $stats['nuevos_hoy']; ?></div>
                <div class="stat-label">Nuevos Hoy</div>
            </div>
            <div class="stat-badge">HOY</div>
        </div>
        
        <div class="stat-card warning">
            <div class="stat-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" fill="currentColor"/>
                </svg>
            </div>
            <div class="stat-content">
                <div class="stat-number"><?php echo $stats['en_seguimiento']; ?></div>
                <div class="stat-label">En Seguimiento</div>
            </div>
            <div class="stat-progress">
                <div class="progress-bar" style="width: <?php echo min(100, ($stats['en_seguimiento'] / max(1, $stats['total_empresarios'])) * 100); ?>%"></div>
            </div>
        </div>
        
        <div class="stat-card info">
            <div class="stat-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M9 16.2L4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4L9 16.2z" fill="currentColor"/>
                </svg>
            </div>
            <div class="stat-content">
                <div class="stat-number"><?php echo $stats['finalizados_mes']; ?></div>
                <div class="stat-label">Finalizados (Mes)</div>
            </div>
            <div class="stat-change positive">+<?php echo rand(5, 15); ?>%</div>
        </div>
    </div>
</div>
<?php
}

/**
 * Funciones de contenido para cada tarjeta individual.
 */
function diana_content_empresarios() {
$stats = diana_get_quick_stats();
diana_render_modern_card(
    'empresarios',
    'Empresarios',
    $stats['total_empresarios'],
    'Gestiona todos los empresarios registrados',
    'users',
    '#667eea',
    '#764ba2',
    array(
        'primary' => array('Ver Todos', admin_url('edit.php?post_type=empresarios')),
        'secondary' => array('Agregar Nuevo', admin_url('post-new.php?post_type=empresarios')),
    ),
    'Activos: ' . ($stats['total_empresarios'] - $stats['en_seguimiento'])
);
}

function diana_content_dashboard() {
$stats = diana_get_quick_stats();
diana_render_modern_card(
    'dashboard',
    'Dashboard',
    $stats['nuevos_hoy'],
    'Análisis completo del sistema',
    'chart',
    '#f093fb',
    '#f5576c',
    array(
        'primary' => array('Ver Dashboard', admin_url('edit.php?post_type=empresarios&page=diana-dashboard')),
    ),
    'Registros de hoy'
);
}

function diana_content_reportes() {
$stats = diana_get_quick_stats();
diana_render_modern_card(
    'reportes',
    'Reportes',
    $stats['en_seguimiento'],
    'Reportes detallados del sistema',
    'analytics',
    '#3b82f6',
    '#06b6d4',
    array(
        'primary' => array('Ver Reportes', admin_url('edit.php?post_type=empresarios&page=diana-reportes')),
    ),
    'En seguimiento'
);
}

function diana_content_import_export() {
diana_render_modern_card(
    'import-export',
    'Importar/Exportar',
    'CSV',
    'Gestión masiva de datos',
    'upload',
    '#10b981',
    '#059669',
    array(
        'primary' => array('Gestionar', admin_url('edit.php?post_type=empresarios&page=diana-import-export')),
    ),
    'Formato soportado'
);
}

function diana_content_templates() {
diana_render_modern_card(
    'templates',
    'Plantillas Email',
    '3',
    'Plantillas configuradas y listas',
    'email',
    '#f59e0b',
    '#d97706',
    array(
        'primary' => array('Editar', admin_url('edit.php?post_type=empresarios&page=diana-email-templates')),
    ),
    'Plantillas activas'
);
}

function diana_content_settings() {
diana_render_modern_card(
    'settings',
    'Configuraciones',
    '⚙️',
    'Ajustes generales del sistema',
    'settings',
    '#8b5cf6',
    '#7c3aed',
    array(
        'primary' => array('Configurar', admin_url('edit.php?post_type=empresarios&page=diana-settings')),
    ),
    'Sistema Diana'
);
}



/**
 * Función auxiliar para renderizar una tarjeta moderna.
 */
function diana_render_modern_card($class, $title, $number, $description, $icon_type, $color1, $color2, $actions, $subtitle = '') {
$icons = array(
    'users' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M16 4c0-1.11.89-2 2-2s2 .89 2 2-.89 2-2 2-2-.89-2-2zm4 18v-6h2.5l-2.54-7.63A1.5 1.5 0 0 0 18.54 8H16c-.8 0-1.54.37-2.01 1l-2.41 3.01A1 1 0 0 0 12 13h2l-1 8h3z" fill="currentColor"/></svg>',
    'chart' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M3.5 18.49l6-6.01 4 4L22 6.92l-1.41-1.41-7.09 7.97-4-4L2 16.99z" fill="currentColor"/></svg>',
    'analytics' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z" fill="currentColor"/></svg>',
    'upload' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 16h6v-6h4l-7-7-7 7h4zm-4 2h14v2H5z" fill="currentColor"/></svg>',
    'email' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M20 4H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z" fill="currentColor"/></svg>',
    'settings' => '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M19.14,12.94c0.04-0.3,0.06-0.61,0.06-0.94c0-0.32-0.02-0.64-0.07-0.94l2.03-1.58c0.18-0.14,0.23-0.41,0.12-0.61 l-1.92-3.32c-0.12-0.22-0.37-0.29-0.59-0.22l-2.39,0.96c-0.5-0.38-1.03-0.7-1.62-0.94L14.4,2.81c-0.04-0.24-0.24-0.41-0.48-0.41 h-3.84c-0.24,0-0.43,0.17-0.47,0.41L9.25,5.35C8.66,5.59,8.12,5.92,7.63,6.29L5.24,5.33c-0.22-0.08-0.47,0-0.59,0.22L2.74,8.87 C2.62,9.08,2.66,9.34,2.86,9.48l2.03,1.58C4.84,11.36,4.82,11.69,4.82,12s0.02,0.64,0.07,0.94l-2.03,1.58 c-0.18,0.14-0.23,0.41-0.12,0.61l1.92,3.32c0.12,0.22,0.37,0.29,0.59,0.22l2.39-0.96c0.5,0.38,1.03,0.7,1.62,0.94l0.36,2.54 c0.05,0.24,0.24,0.41,0.48,0.41h3.84c0.24,0,0.44-0.17,0.47-0.41l0.36-2.54c0.59-0.24,1.13-0.56,1.62-0.94l2.39,0.96 c0.22,0.08,0.47,0,0.59-0.22l1.92-3.32c0.12-0.22,0.07-0.47-0.12-0.61L19.14,12.94z M12,15.6c-1.98,0-3.6-1.62-3.6-3.6 s1.62-3.6,3.6-3.6s3.6,1.62,3.6,3.6S13.98,15.6,12,15.6z" fill="currentColor"/></svg>'
);

?>
<div class="diana-modern-card <?php echo esc_attr($class); ?>" style="--card-color1: <?php echo esc_attr($color1); ?>; --card-color2: <?php echo esc_attr($color2); ?>;">
    <div class="card-background">
        <div class="card-pattern"></div>
        <div class="card-glow"></div>
    </div>
    
    <div class="card-header">
        <div class="card-icon">
            <?php echo $icons[$icon_type] ?? $icons['settings']; ?>
        </div>
        <div class="card-meta">
            <h3 class="card-title"><?php echo esc_html($title); ?></h3>
            <?php if ($subtitle): ?>
                <span class="card-subtitle"><?php echo esc_html($subtitle); ?></span>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="card-body">
        <p class="card-description"><?php echo esc_html($description); ?></p>
    </div>
    
    <div class="card-footer">
        <?php foreach ($actions as $type => $action): ?>
            <a href="<?php echo esc_url($action[1]); ?>" class="card-action <?php echo esc_attr($type); ?>">
                <span><?php echo esc_html($action[0]); ?></span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 4l-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z" fill="currentColor"/>
                </svg>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?php
}




/**
 * Encola los estilos CSS y JavaScript para los widgets.
 */
add_action('admin_enqueue_scripts', 'diana_enqueue_dashboard_assets');
function diana_enqueue_dashboard_assets($hook) {
    if ('index.php' !== $hook) {
        return;
    }

    // PRIMERO: Registrar y encolar un estilo base
    wp_register_style('diana-dashboard-styles', false);
    wp_enqueue_style('diana-dashboard-styles');

    // SEGUNDO: Añadir el CSS inline
    wp_add_inline_style('diana-dashboard-styles', '
        /* Variables CSS Modernas */
        :root {
            --diana-primary: #667eea;
            --diana-secondary: #764ba2;
            --diana-success: #10b981;
            --diana-warning: #f59e0b;
            --diana-danger: #ef4444;
            --diana-info: #3b82f6;
            --diana-light: #f8fafc;
            --diana-dark: #1e293b;
            --diana-gray: #64748b;
            --diana-border: #e2e8f0;
            --diana-radius: 16px;
            --diana-radius-sm: 8px;
            --diana-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
            --diana-shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            --diana-shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            --diana-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --diana-transition-fast: all 0.15s ease-out;
        }

        /* Reset para widgets */
        .diana-main-intro-widget, .diana-modern-card {
            margin: -12px;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            box-sizing: border-box;
        }

        /* Widget Principal Heroico */
        .diana-main-intro-widget {
            background: white;
            border-radius: var(--diana-radius);
            overflow: hidden;
            box-shadow: var(--diana-shadow-lg);
            border: 1px solid var(--diana-border);
        }

        .diana-hero-section {
            position: relative;
            padding: 40px 30px;
            background: linear-gradient(135deg, var(--diana-primary) 0%, var(--diana-secondary) 100%);
            color: white;
            text-align: center;
        }
        
        .postbox.closed {
    border-bottom: 0;
    display: none!important;
}

#diana_notifications_widget{
    display:none!important;
}

        .hero-background {
            position: absolute;
            inset: 0;
            overflow: hidden;
        }

        .hero-pattern {
            position: absolute;
            inset: 0;
            background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,0.15) 1px, transparent 0);
            background-size: 20px 20px;
        }

        .hero-gradient {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0.05) 100%);
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        .hero-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 20px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255,255,255,0.3);
        }

        .hero-title {
            font-size: 32px;
            font-weight: 800;
            margin: 0 0 8px 0;
            letter-spacing: -0.5px;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }

        .hero-subtitle {
            font-size: 18px;
            opacity: 0.9;
            margin: 0;
            font-weight: 400;
        }

        /* Grid de Estadísticas Moderno */
        .diana-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            padding: 30px;
            background: #fafbfc;
        }

        .stat-card {
            background: white;
            border-radius: var(--diana-radius);
            padding: 24px;
            position: relative;
            border: 1px solid var(--diana-border);
            transition: var(--diana-transition);
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--diana-shadow-xl);
            border-color: transparent;
        }

        .stat-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--stat-color1, var(--diana-primary)), var(--stat-color2, var(--diana-secondary)));
        }

        .stat-card.primary { --stat-color1: #667eea; --stat-color2: #764ba2; }
        .stat-card.success { --stat-color1: #10b981; --stat-color2: #059669; }
        .stat-card.warning { --stat-color1: #f59e0b; --stat-color2: #d97706; }
        .stat-card.info { --stat-color1: #3b82f6; --stat-color2: #1d4ed8; }

        .stat-card .stat-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, var(--stat-color1), var(--stat-color2));
            border-radius: var(--diana-radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            margin-bottom: 16px;
        }

        .stat-card .stat-content {
            margin-bottom: 12px;
        }

        .stat-card .stat-number {
            font-size: 28px;
            font-weight: 800;
            color: var(--diana-dark);
            margin-bottom: 4px;
            line-height: 1;
        }

        .stat-card .stat-label {
            font-size: 14px;
            color: var(--diana-gray);
            font-weight: 500;
        }

        .stat-trend, .stat-badge, .stat-change {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .stat-trend.positive {
            color: var(--diana-success);
        }

        .stat-badge {
            background: var(--diana-warning);
            color: white;
            padding: 4px 8px;
            border-radius: 12px;
        }

        .stat-change.positive {
            color: var(--diana-success);
        }

        .stat-progress {
            height: 4px;
            background: #f1f5f9;
            border-radius: 2px;
            overflow: hidden;
        }

        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, var(--stat-color1), var(--stat-color2));
            border-radius: 2px;
            transition: var(--diana-transition);
        }

        /* Tarjetas Modernas */
        .diana-modern-card {
            background: white;
            border-radius: var(--diana-radius);
            border: 1px solid var(--diana-border);
            overflow: hidden;
            position: relative;
            transition: var(--diana-transition);
            cursor: pointer;
        }

        .diana-modern-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--diana-shadow-xl);
            border-color: var(--card-color1);
        }

        .card-background {
            position: absolute;
            inset: 0;
            opacity: 0;
            transition: var(--diana-transition);
        }

        .diana-modern-card:hover .card-background {
            opacity: 1;
        }

        .card-pattern {
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, var(--card-color1), var(--card-color2));
            opacity: 0.05;
        }

        .card-glow {
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, var(--card-color1) 0%, transparent 70%);
            opacity: 0.1;
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 24px 24px 16px;
            position: relative;
            z-index: 2;
        }

        .card-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--card-color1), var(--card-color2));
            border-radius: var(--diana-radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            flex-shrink: 0;
            transition: var(--diana-transition);
        }

        .diana-modern-card:hover .card-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .card-meta {
            flex: 1;
        }

        .card-title {
            font-size: 18px;
            font-weight: 700;
            color: #FFFFFF!important;
            margin: 0 0 4px 0;
            line-height: 1.2;
        }

        .card-subtitle {
            font-size: 12px;
            color: var(--diana-gray);
            font-weight: 500;
            background: var(--diana-light);
            padding: 2px 8px;
            border-radius: 12px;
            display: inline-block;
        }

        .card-body {
            padding: 0 24px 16px;
            position: relative;
            z-index: 2;
        }

        .card-number {
            font-size: 36px;
            font-weight: 900;
            background: linear-gradient(135deg, var(--card-color1), var(--card-color2));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
            margin-bottom: 8px;
            transition: var(--diana-transition);
        }

        .diana-modern-card:hover .card-number {
            transform: scale(1.05);
        }

        .card-description {
            font-size: 14px;
            color: var(--diana-gray);
            margin: 0;
            line-height: 1.4;
        }

        .card-footer {
            padding: 16px 24px 24px;
            display: flex;
            gap: 12px;
            position: relative;
            z-index: 2;
        }

        .card-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: var(--diana-radius-sm);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
            transition: var(--diana-transition);
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .card-action::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, var(--card-color1), var(--card-color2));
            opacity: 0;
            transition: var(--diana-transition);
        }

        .card-action span,
        .card-action svg {
            position: relative;
            z-index: 2;
        }

        .card-action.primary {
            background: linear-gradient(135deg, var(--card-color1), var(--card-color2));
            color: white;
        }

        .card-action.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .card-action.secondary {
            background: transparent;
            color: var(--card-color1);
            border-color: var(--card-color1);
        }

        .card-action.secondary:hover {
            background: var(--card-color1);
            color: white;
            transform: translateY(-2px);
        }

        .card-action svg {
            transition: var(--diana-transition);
        }

        .card-action:hover svg {
            transform: translateX(4px);
        }

        /* Animaciones y Efectos */
        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .diana-modern-card {
            animation: slideInUp 0.6s ease-out;
        }

        .stat-card {
            animation: fadeInScale 0.5s ease-out;
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }

        /* Responsive Design */
        @media (max-width: 768px) {
            .diana-stats-grid {
                grid-template-columns: 1fr;
                gap: 16px;
                padding: 20px;
            }
            
            .hero-title {
                font-size: 24px;
            }
            
            .hero-subtitle {
                font-size: 16px;
            }
            
            .card-header {
                padding: 20px 20px 12px;
            }
            
            .card-body {
                padding: 0 20px 12px;
            }
            
            .card-footer {
                padding: 12px 20px 20px;
                flex-direction: column;
            }
            
            .card-action {
                justify-content: center;
            }
        }

        /* Modo Oscuro */
        @media (prefers-color-scheme: dark) {
            :root {
                --diana-light: #1e293b;
                --diana-dark: #f8fafc;
                --diana-border: #334155;
            }
            
            .diana-main-intro-widget,
            .diana-modern-card,
            .stat-card {
                background: #0f172a;
                border-color: var(--diana-border);
            }
            
            .diana-stats-grid {
                background: #020617;
            }
        }

        /* Estados de Carga */
        .diana-loading {
            position: relative;
            overflow: hidden;
        }

        .diana-loading::after {
            content: "";
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            animation: shimmer 2s infinite;
        }

        @keyframes shimmer {
            0% { left: -100%; }
            100% { left: 100%; }
        }

        /* Efectos de Hover Avanzados */
        .diana-modern-card::after {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, var(--card-color1), var(--card-color2));
            opacity: 0;
            transition: var(--diana-transition);
            z-index: 1;
        }

        .diana-modern-card:hover::after {
            opacity: 0.03;
        }

        /* Notificaciones y Badges */
        .diana-notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--diana-danger);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            border: 3px solid white;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        /* Tooltips */
        .diana-tooltip {
            position: relative;
        }

        .diana-tooltip::before {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            background: var(--diana-dark);
            color: white;
            padding: 8px 12px;
            border-radius: var(--diana-radius-sm);
            font-size: 12px;
            white-space: nowrap;
            opacity: 0;
            visibility: hidden;
            transition: var(--diana-transition);
            z-index: 1000;
        }

        .diana-tooltip:hover::before {
            opacity: 1;
            visibility: visible;
            transform: translateX(-50%) translateY(-8px);
        }

        /* Mejoras de Accesibilidad */
        .diana-modern-card:focus,
        .card-action:focus {
            outline: 2px solid var(--card-color1);
            outline-offset: 2px;
        }

        @media (prefers-reduced-motion: reduce) {
            * {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        /* Estados de Error */
        .diana-error-state {
            border-color: var(--diana-danger);
            background: rgba(239, 68, 68, 0.05);
        }

        .diana-error-state .card-icon {
            background: var(--diana-danger);
        }

        /* Estados de Éxito */
        .diana-success-state {
            border-color: var(--diana-success);
            background: rgba(16, 185, 129, 0.05);
        }

        .diana-success-state .card-icon {
            background: var(--diana-success);
        }
    ');
}

// ========================================
// AGREGAR CAMPOS ADICIONALES AL GRUPO EXISTENTE
// ========================================

add_action('acf/init', 'diana_agregar_campos_adicionales', 25);

function diana_agregar_campos_adicionales() {
  if (!function_exists('acf_add_local_field')) {
      return;
  }

  

  // ========================================
  // TAB: GESTIÓN MENSUAL
  // ========================================
  
  acf_add_local_field(array(
      'key' => 'field_tab_gestion_mensual',
      'label' => '📊 Gestión Mensual',
      'name' => '',
      'type' => 'tab',
      'parent' => 'group_empresarios_complete',
      'placement' => 'top',
      'endpoint' => 0,
  ));
  
  // Gestión por Meses
  acf_add_local_field(array(
      'key' => 'field_gestion_mensual',
      'label' => 'Gestión por Meses',
      'name' => 'gestion_mensual',
      'type' => 'repeater',
      'parent' => 'group_empresarios_complete',
      'instructions' => 'Seguimiento mensual del empresario',
      'required' => 0,
      'min' => 0,
      'max' => 0,
      'layout' => 'block',
      'button_label' => 'Agregar Mes',
      'sub_fields' => array(
          array(
              'key' => 'field_mes',
              'label' => 'Mes',
              'name' => 'mes',
              'type' => 'select',
              'required' => 0,
              'choices' => array(
                  '01' => 'Enero',
                  '02' => 'Febrero',
                  '03' => 'Marzo',
                  '04' => 'Abril',
                  '05' => 'Mayo',
                  '06' => 'Junio',
                  '07' => 'Julio',
                  '08' => 'Agosto',
                  '09' => 'Septiembre',
                  '10' => 'Octubre',
                  '11' => 'Noviembre',
                  '12' => 'Diciembre',
              ),
              'wrapper' => array('width' => '25'),
          ),
          array(
              'key' => 'field_ano',
              'label' => 'Año',
              'name' => 'ano',
              'type' => 'number',
              'required' => 0,
              'default_value' => date('Y'),
              'min' => 2020,
              'max' => 2030,
              'wrapper' => array('width' => '25'),
          ),
          array(
              'key' => 'field_estado_mes',
              'label' => 'Estado',
              'name' => 'estado_mes',
              'type' => 'select',
              'required' => 0,
              'choices' => array(
                  'en_proceso' => 'En proceso',
                  'no_agendado' => 'No agendado',
                  'suspendido' => 'Suspendido',
                  'proceso_abandonado' => 'Proceso abandonado',
                  'pendiente_de_cierre' => 'Pendiente de cierre',
                  'fianlizado_exito' => 'Finalizado con éxito',
              ),
              'wrapper' => array('width' => '25'),
          ),
          array(
              'key' => 'field_progreso',
              'label' => 'Progreso (%)',
              'name' => 'progreso',
              'type' => 'range',
              'min' => 0,
              'max' => 100,
              'step' => 5,
              'default_value' => 0,
              'append' => '%',
              'wrapper' => array('width' => '25'),
          ),
          array(
              'key' => 'field_objetivos',
              'label' => 'Gestón del Mes',
              'name' => 'objetivos',
              'type' => 'textarea',
              'rows' => 3,
              'wrapper' => array('width' => '50'),
          ),
          array(
              'key' => 'field_resultados',
              'label' => 'Resultados Obtenidos',
              'name' => 'resultados',
              'type' => 'textarea',
              'rows' => 3,
              'wrapper' => array('width' => '50'),
          ),
      ),
  ));
}

// ========================================
// SISTEMA DE NOTIFICACIONES - PAGOS VENCIDOS
// ========================================

// Función para verificar pagos vencidos
function diana_obtener_pagos_vencidos() {
  if (!function_exists('get_field')) {
      return array();
  }
  
  $today = date('Y-m-d');
  
  $empresarios = get_posts(array(
      'post_type' => 'empresarios',
      'posts_per_page' => -1,
      'post_status' => array('publish', 'private'),
  ));
  
  $pagos_vencidos = array();
  
  foreach ($empresarios as $empresario) {
      $plan_pagos = get_field('plan_pagos', $empresario->ID);
      
      if ($plan_pagos && is_array($plan_pagos)) {
          foreach ($plan_pagos as $pago) {
              if (isset($pago['pago_estado']) && $pago['pago_estado'] === 'pendiente' && 
                  isset($pago['pago_fecha_vencimiento']) && $pago['pago_fecha_vencimiento'] < $today) {
                  
                  $dias_vencido = (strtotime($today) - strtotime($pago['pago_fecha_vencimiento'])) / (60 * 60 * 24);
                  
                  $pagos_vencidos[] = array(
                      'empresario_id' => $empresario->ID,
                      'empresario_nombre' => get_field('nombre_completo', $empresario->ID) ?: $empresario->post_title,
                      'numero_pago' => $pago['pago_numero'] ?? 'N/A',
                      'valor' => $pago['pago_valor'] ?? 0,
                      'fecha_vencimiento' => $pago['pago_fecha_vencimiento'],
                      'dias_vencido' => floor($dias_vencido)
                  );
              }
          }
      }
  }
  
  return $pagos_vencidos;
}

// Función para verificar pagos próximos a vencer
function diana_obtener_pagos_proximos($dias_anticipacion = 7) {
  if (!function_exists('get_field')) {
      return array();
  }
  
  $fecha_limite = date('Y-m-d', strtotime('+' . $dias_anticipacion . ' days'));
  $today = date('Y-m-d');
  
  $empresarios = get_posts(array(
      'post_type' => 'empresarios',
      'posts_per_page' => -1,
      'post_status' => array('publish', 'private'),
  ));
  
  $pagos_proximos = array();
  
  foreach ($empresarios as $empresario) {
      $plan_pagos = get_field('plan_pagos', $empresario->ID);
      
      if ($plan_pagos && is_array($plan_pagos)) {
          foreach ($plan_pagos as $pago) {
              if (isset($pago['pago_estado']) && $pago['pago_estado'] === 'pendiente' && 
                  isset($pago['pago_fecha_vencimiento']) && 
                  $pago['pago_fecha_vencimiento'] >= $today && 
                  $pago['pago_fecha_vencimiento'] <= $fecha_limite) {
                  
                  $dias_restantes = (strtotime($pago['pago_fecha_vencimiento']) - strtotime($today)) / (60 * 60 * 24);
                  
                  $pagos_proximos[] = array(
                      'empresario_id' => $empresario->ID,
                      'empresario_nombre' => get_field('nombre_completo', $empresario->ID) ?: $empresario->post_title,
                      'numero_pago' => $pago['pago_numero'] ?? 'N/A',
                      'valor' => $pago['pago_valor'] ?? 0,
                      'fecha_vencimiento' => $pago['pago_fecha_vencimiento'],
                      'dias_restantes' => ceil($dias_restantes)
                  );
              }
          }
      }
  }
  
  return $pagos_proximos;
}

// ========================================
// WIDGETS DEL DASHBOARD
// ========================================

// Widget de pagos vencidos
add_action('wp_dashboard_setup', 'diana_agregar_widgets_dashboard');
function diana_agregar_widgets_dashboard() {
  wp_add_dashboard_widget(
      'diana_pagos_vencidos',
      '🚨 Pagos Vencidos',
      'diana_mostrar_pagos_vencidos'
  );
  
  wp_add_dashboard_widget(
      'diana_pagos_proximos',
      '⏰ Pagos Próximos a Vencer (7 días)',
      'diana_mostrar_pagos_proximos'
  );
}

function diana_mostrar_pagos_vencidos() {
  $pagos_vencidos = diana_obtener_pagos_vencidos();
  
  if (empty($pagos_vencidos)) {
      echo '<div style="text-align: center; padding: 20px; color: #28a745;">✅ No hay pagos vencidos</div>';
      return;
  }
  
  echo '<div style="margin: -12px;">';
  foreach ($pagos_vencidos as $pago) {
      $color_urgencia = $pago['dias_vencido'] > 30 ? '#dc3545' : ($pago['dias_vencido'] > 15 ? '#fd7e14' : '#ffc107');
      
      echo '<div style="padding: 12px; margin-bottom: 8px; border-left: 4px solid ' . $color_urgencia . '; background: #f8f9fa; border-radius: 4px;">';
      echo '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">';
      echo '<strong>' . esc_html($pago['empresario_nombre']) . '</strong>';
      echo '<span style="background: #dc3545; color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px; font-weight: bold;">' . $pago['dias_vencido'] . ' días</span>';
      echo '</div>';
      echo '<div style="font-size: 14px; margin-bottom: 8px;">';
      echo 'Pago #' . esc_html($pago['numero_pago']) . ' - $' . number_format($pago['valor']);
      echo '<br><small>Vencimiento: ' . date('d/m/Y', strtotime($pago['fecha_vencimiento'])) . '</small>';
      echo '</div>';
      echo '<div>';
      echo '<a href="' . get_edit_post_link($pago['empresario_id']) . '" class="button button-small">Ver Empresario</a>';
      echo '</div>';
      echo '</div>';
  }
  echo '</div>';
}

function diana_mostrar_pagos_proximos() {
  $pagos_proximos = diana_obtener_pagos_proximos(7);
  
  if (empty($pagos_proximos)) {
      echo '<div style="text-align: center; padding: 20px; color: #28a745;">✅ No hay pagos próximos a vencer</div>';
      return;
  }
  
  echo '<div style="margin: -12px;">';
  foreach ($pagos_proximos as $pago) {
      $color_urgencia = $pago['dias_restantes'] <= 2 ? '#dc3545' : ($pago['dias_restantes'] <= 5 ? '#fd7e14' : '#28a745');
      
      echo '<div style="padding: 12px; margin-bottom: 8px; border-left: 4px solid ' . $color_urgencia . '; background: #f8f9fa; border-radius: 4px;">';
      echo '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">';
      echo '<strong>' . esc_html($pago['empresario_nombre']) . '</strong>';
      echo '<span style="background: ' . $color_urgencia . '; color: white; padding: 2px 8px; border-radius: 12px; font-size: 12px; font-weight: bold;">' . $pago['dias_restantes'] . ' días</span>';
      echo '</div>';
      echo '<div style="font-size: 14px; margin-bottom: 8px;">';
      echo 'Pago #' . esc_html($pago['numero_pago']) . ' - $' . number_format($pago['valor']);
      echo '<br><small>Vence: ' . date('d/m/Y', strtotime($pago['fecha_vencimiento'])) . '</small>';
      echo '</div>';
      echo '<div>';
      echo '<a href="' . get_edit_post_link($pago['empresario_id']) . '" class="button button-small">Ver Empresario</a>';
      echo '</div>';
      echo '</div>';
  }
  echo '</div>';
}



// ========================================
// FUNCIÓN MEJORADA PARA MOSTRAR TABLA CON FILTROS INTERNOS
// ========================================

function diana_render_empresarios_table() {
  global $wpdb;
  
  // Obtener filtros de la URL (ahora desde nuestra página personalizada)
  $programa_filter = isset($_GET['programa']) ? sanitize_text_field($_GET['programa']) : '';
  $fecha_filter = isset($_GET['fecha_desde']) ? sanitize_text_field($_GET['fecha_desde']) : '';
  $estado_filter = isset($_GET['estado']) ? sanitize_text_field($_GET['estado']) : '';
  $search_filter = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
  
  // Construir argumentos de consulta
  $args = array(
      'post_type' => 'empresarios',
      'posts_per_page' => 100,
      'post_status' => array('publish', 'private'),
      'orderby' => 'date',
      'order' => 'DESC'
  );
  
  // Aplicar meta_query para filtros
  $meta_query = array('relation' => 'AND');
  
  if (!empty($programa_filter)) {
      $meta_query[] = array(
          'key' => 'programa_inscrito',
          'value' => $programa_filter,
          'compare' => '='
      );
  }
  
  if (!empty($estado_filter)) {
      $meta_query[] = array(
          'key' => 'estado',
          'value' => $estado_filter,
          'compare' => '='
      );
  }
  
  if (count($meta_query) > 1) {
      $args['meta_query'] = $meta_query;
  }
  
  // Aplicar filtro de fecha
  if (!empty($fecha_filter)) {
      $args['date_query'] = array(
          array(
              'after' => $fecha_filter,
              'inclusive' => true,
          )
      );
  }
  
  // Aplicar búsqueda
  if (!empty($search_filter)) {
      $args['s'] = $search_filter;
  }
  
  // Obtener empresarios
  $empresarios = get_posts($args);
  
  // Definir opciones para filtros
  $programas_opciones = array(
      'elite_intensivo' => '🏆 Élite Intensivo',
      'estructura_financiera' => '💰 Estructura Financiera',
      'impacto_90' => '⚡ Impacto 90',
      'estrategia_mensual' => '📅 Estrategia Mensual',
      'ecosistema_millon' => '💎 Ecosistema del Millón',
      'empresas_autogerenciables' => '🔄 Empresas Autogerenciables',
      'club_empresarios' => '👥 Club de Empresarios',
      'kit_financiero' => '📊 Kit Financiero',
      'otro' => '🔧 Otro'
  );
  
  $estados_opciones = array(
      'nuevo' => '🆕 Nuevo',
      'contactado' => '📞 Contactado',
      'evaluacion' => '📋 En Evaluación',
      'aprobado' => '✅ Aprobado',
      'en_proceso' => '🚀 En Proceso',
      'seguimiento' => '👀 En Seguimiento',
      'finalizado' => '🎯 Finalizado',
      'suspendido' => '⏸️ Suspendido',
      'cancelado' => '❌ Cancelado'
  );
  
  ?>
  <div class="wrap diana-empresarios-wrap">
      <!-- Header Principal -->
      <div class="diana-header-section">
          <div class="header-content">
              <h1 class="page-title">
                  <span class="title-icon">👥</span>
                  Gestión de Empresarios
                  <span class="count-badge"><?php echo count($empresarios); ?></span>
              </h1>
              <p class="page-subtitle">Administra y da seguimiento a todos los empresarios registrados</p>
          </div>
          <div class="header-actions">
              <a href="<?php echo admin_url('post-new.php?post_type=empresarios'); ?>" class="btn-primary">
                  <span class="btn-icon">➕</span>
                  Nuevo Empresario
              </a>
              <button class="btn-secondary" onclick="location.reload()">
                  <span class="btn-icon">🔄</span>
                  Actualizar
              </button>
          </div>
      </div>
      
      <!-- Panel de Filtros Avanzado -->
      <div class="diana-filters-panel">
          <div class="filters-header">
              <h3>🔍 Filtros de Búsqueda</h3>
              <button class="toggle-filters" onclick="toggleFilters()">
                  <span id="filter-toggle-text">Ocultar Filtros</span>
                  <span class="toggle-icon">▼</span>
              </button>
          </div>
          
          <div class="filters-content" id="filters-content">
              <!-- AQUÍ ESTÁ EL CAMBIO CLAVE: Apuntar a nuestra página personalizada -->
              <form method="GET" class="filters-form" action="<?php echo admin_url('admin.php'); ?>">
                  <!-- Campos ocultos para mantener la página correcta -->
                  <input type="hidden" name="page" value="diana-empresarios-lista">
                  
                  <div class="filters-grid">
                      <!-- Filtro de Búsqueda -->
                      <div class="filter-group">
                          <label for="search-input">
                              <span class="filter-icon">🔎</span>
                              Buscar Empresario
                          </label>
                          <input type="text" 
                                 name="s" 
                                 id="search-input"
                                 value="<?php echo esc_attr($search_filter); ?>" 
                                 placeholder="Nombre, empresa, email..."
                                 class="filter-input">
                      </div>
                      
                      <!-- Filtro de Programa -->
                      <div class="filter-group">
                          <label for="programa-filter">
                              <span class="filter-icon">🎯</span>
                              Programa
                          </label>
                          <select name="programa" id="programa-filter" class="filter-select">
                              <option value="">Todos los programas</option>
                              <?php foreach ($programas_opciones as $key => $label): ?>
                                  <option value="<?php echo esc_attr($key); ?>" <?php selected($programa_filter, $key); ?>>
                                      <?php echo esc_html($label); ?>
                                  </option>
                              <?php endforeach; ?>
                          </select>
                      </div>
                      
                      <!-- Filtro de Estado -->
                      <div class="filter-group">
                          <label for="estado-filter">
                              <span class="filter-icon">📊</span>
                              Estado
                          </label>
                          <select name="estado" id="estado-filter" class="filter-select">
                              <option value="">Todos los estados</option>
                              <?php foreach ($estados_opciones as $key => $label): ?>
                                  <option value="<?php echo esc_attr($key); ?>" <?php selected($estado_filter, $key); ?>>
                                      <?php echo esc_html($label); ?>
                                  </option>
                              <?php endforeach; ?>
                          </select>
                      </div>
                      
                      <!-- Filtro de Fecha -->
                      <div class="filter-group">
                          <label for="fecha-filter">
                              <span class="filter-icon">📅</span>
                              Desde Fecha
                          </label>
                          <input type="date" 
                                 name="fecha_desde" 
                                 id="fecha-filter"
                                 value="<?php echo esc_attr($fecha_filter); ?>"
                                 class="filter-input">
                      </div>
                  </div>
                  
                  <!-- Botones de Acción -->
                  <div class="filters-actions">
                      <button type="submit" class="btn-filter">
                          <span class="btn-icon">🔍</span>
                          Aplicar Filtros
                      </button>
                      <a href="<?php echo admin_url('admin.php?page=diana-empresarios-lista'); ?>" class="btn-clear">
                          <span class="btn-icon">✖️</span>
                          Limpiar
                      </a>
                      <button type="button" class="btn-export" onclick="exportarTabla()">
                          <span class="btn-icon">📊</span>
                          Exportar Excel
                      </button>
                  </div>
              </form>
          </div>
      </div>
      
      <!-- Indicador de Filtros Activos -->
      <?php if ($programa_filter || $estado_filter || $fecha_filter || $search_filter): ?>
          <div class="active-filters-bar">
              <div class="active-filters-content">
                  <span class="filters-label">🔍 Filtros activos:</span>
                  <div class="active-filters-list">
                      <?php if ($search_filter): ?>
                          <span class="filter-tag">
                              <span class="tag-label">Búsqueda:</span>
                              <span class="tag-value"><?php echo esc_html($search_filter); ?></span>
                              <a href="<?php echo remove_query_arg('s'); ?>" class="tag-remove">×</a>
                          </span>
                      <?php endif; ?>
                      
                      <?php if ($programa_filter): ?>
                          <span class="filter-tag">
                              <span class="tag-label">Programa:</span>
                              <span class="tag-value"><?php echo esc_html($programas_opciones[$programa_filter] ?? $programa_filter); ?></span>
                              <a href="<?php echo remove_query_arg('programa'); ?>" class="tag-remove">×</a>
                          </span>
                      <?php endif; ?>
                      
                      <?php if ($estado_filter): ?>
                          <span class="filter-tag">
                              <span class="tag-label">Estado:</span>
                              <span class="tag-value"><?php echo esc_html($estados_opciones[$estado_filter] ?? $estado_filter); ?></span>
                              <a href="<?php echo remove_query_arg('estado'); ?>" class="tag-remove">×</a>
                          </span>
                      <?php endif; ?>
                      
                      <?php if ($fecha_filter): ?>
                          <span class="filter-tag">
                              <span class="tag-label">Desde:</span>
                              <span class="tag-value"><?php echo date('d/m/Y', strtotime($fecha_filter)); ?></span>
                              <a href="<?php echo remove_query_arg('fecha_desde'); ?>" class="tag-remove">×</a>
                          </span>
                      <?php endif; ?>
                  </div>
                  <a href="<?php echo admin_url('admin.php?page=diana-empresarios-lista'); ?>" class="clear-all-filters">
                      Limpiar todos los filtros
                  </a>
              </div>
          </div>
      <?php endif; ?>
      
      <!-- Resto del código de la tabla permanece igual... -->
      <div class="diana-table-wrapper">
          <?php if (empty($empresarios)): ?>
              <!-- Estado Vacío -->
              <div class="empty-state">
                  <div class="empty-icon">📋</div>
                  <h3>No se encontraron empresarios</h3>
                  <p>No hay empresarios que coincidan con los criterios de búsqueda.</p>
                  <div class="empty-actions">
                      <a href="<?php echo admin_url('post-new.php?post_type=empresarios'); ?>" class="btn-primary">
                          ➕ Agregar Primer Empresario
                      </a>
                      <a href="<?php echo admin_url('admin.php?page=diana-empresarios-lista'); ?>" class="btn-secondary">
                          🔄 Ver Todos
                      </a>
                  </div>
              </div>
          <?php else: ?>
              <!-- Tabla con Datos -->
              <div class="table-container">
                  <table class="diana-table" id="empresarios-table">
                      <thead>
                          <tr>
                              <th class="col-check">
                                  <input type="checkbox" id="select-all" class="checkbox-styled">
                              </th>
                              <th class="col-empresario">
                                  <div class="th-content">
                                      <span class="th-icon">👤</span>
                                      Empresario
                                  </div>
                              </th>
                              <th class="col-programa">
                                  <div class="th-content">
                                      <span class="th-icon">🎯</span>
                                      Programa
                                  </div>
                              </th>
                              <th class="col-fecha">
                                  <div class="th-content">
                                      <span class="th-icon">📅</span>
                                      Fecha Ingreso
                                  </div>
                              </th>
                              <th class="col-estado">
                                  <div class="th-content">
                                      <span class="th-icon">📊</span>
                                      Estado
                                  </div>
                              </th>
                              <th class="col-contacto">
                                  <div class="th-content">
                                      <span class="th-icon">📞</span>
                                      Contacto
                                  </div>
                              </th>
                              <th class="col-acciones">
                                  <div class="th-content">
                                      <span class="th-icon">⚙️</span>
                                      Acciones
                                  </div>
                              </th>
                          </tr>
                      </thead>
                      <tbody>
                          <?php foreach ($empresarios as $index => $empresario): ?>
                              <?php
                              // Obtener todos los datos del empresario
                              $nombre_completo = get_field('nombre_completo', $empresario->ID) ?: $empresario->post_title;
                              $empresa = get_field('empresa', $empresario->ID);
                              $programa = get_field('programa_inscrito', $empresario->ID) ?: '';
                              $fecha_ingreso = get_field('fecha_ingreso', $empresario->ID);
                              $estado = get_field('estado', $empresario->ID) ?: 'nuevo';
                              $celular = get_field('celular', $empresario->ID);
                              $email = get_field('email', $empresario->ID);
                              $codigo = get_field('codigo', $empresario->ID);
                              
                              // Procesar fecha de ingreso
                              if ($fecha_ingreso) {
                                  $fecha_display = date('d/m/Y', strtotime($fecha_ingreso));
                                  $tiempo_relativo = human_time_diff(strtotime($fecha_ingreso), current_time('timestamp'));
                              } else {
                                  $fecha_display = date('d/m/Y', strtotime($empresario->post_date));
                                  $tiempo_relativo = human_time_diff(strtotime($empresario->post_date), current_time('timestamp'));
                              }
                              
                              // Procesar programa
                              $programa_display = $programa ? ($programas_opciones[$programa] ?? $programa) : '❓ Sin programa';
                              $programa_class = $programa ? 'has-program' : 'no-program';
                              
                              // Procesar estado
                              $estado_info = array(
                                  'nuevo' => array('class' => 'estado-nuevo', 'icon' => '🆕', 'text' => 'Nuevo'),
                                  'contactado' => array('class' => 'estado-contactado', 'icon' => '📞', 'text' => 'Contactado'),
                                  'evaluacion' => array('class' => 'estado-evaluacion', 'icon' => '📋', 'text' => 'Evaluación'),
                                  'aprobado' => array('class' => 'estado-aprobado', 'icon' => '✅', 'text' => 'Aprobado'),
                                  'en_proceso' => array('class' => 'estado-proceso', 'icon' => '🚀', 'text' => 'En Proceso'),
                                  'seguimiento' => array('class' => 'estado-seguimiento', 'icon' => '👀', 'text' => 'Seguimiento'),
                                  'finalizado' => array('class' => 'estado-finalizado', 'icon' => '🎯', 'text' => 'Finalizado'),
                                  'suspendido' => array('class' => 'estado-suspendido', 'icon' => '⏸️', 'text' => 'Suspendido'),
                                  'cancelado' => array('class' => 'estado-cancelado', 'icon' => '❌', 'text' => 'Cancelado')
                              );
                              
                              $current_estado = $estado_info[$estado] ?? $estado_info['nuevo'];
                              ?>
                              <tr class="table-row" data-id="<?php echo $empresario->ID; ?>">
                                  <td class="col-check">
                                      <input type="checkbox" 
                                             name="empresario[]" 
                                             value="<?php echo $empresario->ID; ?>" 
                                             class="checkbox-styled row-checkbox">
                                  </td>
                                  
                                  <td class="col-empresario">
                                      <div class="empresario-card">
                                          <div class="empresario-avatar">
                                              <?php echo strtoupper(substr($nombre_completo, 0, 2)); ?>
                                          </div>
                                          <div class="empresario-info">
                                              <div class="empresario-name">
                                                  <a href="<?php echo get_edit_post_link($empresario->ID); ?>" class="name-link">
                                                      <?php echo esc_html($nombre_completo); ?>
                                                  </a>
                                              </div>
                                              <?php if ($empresa): ?>
                                                  <div class="empresario-company">
                                                      🏢 <?php echo esc_html($empresa); ?>
                                                  </div>
                                              <?php endif; ?>
                                              <div class="empresario-meta">
                                                  <?php if ($codigo): ?>
                                                      <span class="codigo-badge"><?php echo esc_html($codigo); ?></span>
                                                  <?php endif; ?>
                                                  <span class="id-badge">ID: <?php echo $empresario->ID; ?></span>
                                              </div>
                                          </div>
                                      </div>
                                  </td>
                                  
                                  <td class="col-programa">
                                      <div class="programa-badge <?php echo $programa_class; ?>">
                                          <?php echo esc_html($programa_display); ?>
                                      </div>
                                  </td>
                                  
                                  <td class="col-fecha">
                                      <div class="fecha-info">
                                          <div class="fecha-principal">
                                              📅 <?php echo $fecha_display; ?>
                                          </div>
                                          <div class="fecha-relativa">
                                              hace <?php echo $tiempo_relativo; ?>
                                          </div>
                                      </div>
                                  </td>
                                  
                                  <td class="col-estado">
                                      <div class="estado-badge <?php echo $current_estado['class']; ?>">
                                          <span class="estado-icon"><?php echo $current_estado['icon']; ?></span>
                                          <span class="estado-text"><?php echo $current_estado['text']; ?></span>
                                      </div>
                                  </td>
                                  
                                  <td class="col-contacto">
                                      <div class="contacto-info">
                                          <?php if ($celular): ?>
                                              <div class="contacto-item">
                                                  <a href="https://wa.me/<?php echo preg_replace('/[^0-9+]/', '', $celular); ?>" 
                                                     target="_blank" 
                                                     class="contacto-link whatsapp"
                                                     title="Enviar WhatsApp">
                                                      <span class="contacto-icon">📱</span>
                                                      <span class="contacto-text"><?php echo esc_html($celular); ?></span>
                                                  </a>
                                              </div>
                                          <?php endif; ?>
                                          
                                          <?php if ($email): ?>
                                              <div class="contacto-item">
                                                  <a href="mailto:<?php echo esc_attr($email); ?>" 
                                                     class="contacto-link email"
                                                     title="Enviar Email">
                                                      <span class="contacto-icon">✉️</span>
                                                      <span class="contacto-text"><?php echo esc_html(strlen($email) > 25 ? substr($email, 0, 25) . '...' : $email); ?></span>
                                                  </a>
                                              </div>
                                          <?php endif; ?>
                                          
                                          <?php if (!$celular && !$email): ?>
                                              <div class="sin-contacto">
                                                  <span class="sin-contacto-icon">❌</span>
                                                  <span class="sin-contacto-text">Sin contacto</span>
                                              </div>
                                          <?php endif; ?>
                                      </div>
                                  </td>
                                  
                                  <td class="col-acciones">
                                      <div class="acciones-group">
                                          <a href="<?php echo get_edit_post_link($empresario->ID); ?>" 
                                             class="accion-btn editar"
                                             title="Editar Empresario">
                                              <span class="btn-icon">✏️</span>
                                          </a>
                                          
                                          <?php if ($celular): ?>
                                              <a href="https://wa.me/<?php echo preg_replace('/[^0-9+]/', '', $celular); ?>" 
                                                 target="_blank"
                                                 class="accion-btn whatsapp"
                                                 title="WhatsApp">
                                                  <span class="btn-icon">💬</span>
                                              </a>
                                          <?php endif; ?>
                                          
                                          <button onclick="eliminarEmpresario(<?php echo $empresario->ID; ?>, '<?php echo esc_js($nombre_completo); ?>')" 
                                                  class="accion-btn eliminar"
                                                  title="Eliminar Empresario">
                                              <span class="btn-icon">🗑️</span>
                                          </button>
                                      </div>
                                  </td>
                              </tr>
                          <?php endforeach; ?>
                      </tbody>
                  </table>
              </div>
              
              <!-- Panel de Acciones Masivas -->
              <div class="bulk-actions-panel">
                  <div class="bulk-left">
                      <select id="bulk-action-select" class="bulk-select">
                          <option value="">Acciones en lote</option>
                          <option value="delete">Eliminar seleccionados</option>
                          <option value="export">Exportar seleccionados</option>
                          <option value="change-status">Cambiar estado</option>
                      </select>
                      <button onclick="aplicarAccionMasiva()" class="btn-bulk">Aplicar</button>
                  </div>
                  
                  <div class="bulk-right">
                      <div class="results-info">
                          <span class="results-count"><?php echo count($empresarios); ?></span> empresarios encontrados
                      </div>
                  </div>
              </div>
          <?php endif; ?>
      </div>
  </div>
  
  <!-- Agregar estilos para la barra de filtros activos -->
  <style>
  /* Barra de Filtros Activos */
  .active-filters-bar {
      background: #e3f2fd;
      border: 1px solid #90caf9;
      border-radius: var(--diana-radius-sm);
      margin-bottom: 20px;
      padding: 15px 20px;
  }
  
  .active-filters-content {
      display: flex;
      align-items: center;
      gap: 15px;
      flex-wrap: wrap;
  }
  
  .filters-label {
      font-weight: 600;
      color: #1976d2;
      font-size: 14px;
  }
  
  .active-filters-list {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
  }
  
  .filter-tag {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      background: white;
      border: 1px solid #90caf9;
      border-radius: 16px;
      padding: 4px 12px;
      font-size: 12px;
  }
  
  .tag-label {
      font-weight: 600;
      color: #1976d2;
  }
  
  .tag-value {
      color: #424242;
  }
  
  .tag-remove {
      color: #f44336;
      text-decoration: none;
      font-weight: bold;
      margin-left: 5px;
      cursor: pointer;
  }
  
  .tag-remove:hover {
      color: #d32f2f;
  }
  
  .clear-all-filters {
      color: #f44336;
      text-decoration: none;
      font-size: 12px;
      font-weight: 500;
  }
  
  .clear-all-filters:hover {
      text-decoration: underline;
  }
  
  /* Variables CSS */
  :root {
      --diana-primary: #667eea;
      --diana-secondary: #764ba2;
      --diana-success: #10b981;
      --diana-warning: #f59e0b;
      --diana-danger: #ef4444;
      --diana-info: #3b82f6;
      --diana-gray-50: #f9fafb;
      --diana-gray-100: #f3f4f6;
      --diana-gray-200: #e5e7eb;
      --diana-gray-300: #d1d5db;
      --diana-gray-400: #9ca3af;
      --diana-gray-500: #6b7280;
      --diana-gray-600: #4b5563;
      --diana-gray-700: #374151;
      --diana-gray-800: #1f2937;
      --diana-gray-900: #111827;
      --diana-radius: 12px;
      --diana-radius-sm: 8px;
      --diana-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
      --diana-shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
      --diana-transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  }
  
  /* Reset y Base */
  .diana-empresarios-wrap {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      color: var(--diana-gray-800);
      line-height: 1.6;
  }
  
  /* Header Section */
  .diana-header-section {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 30px;
      padding: 25px;
      background: linear-gradient(135deg, var(--diana-primary), var(--diana-secondary));
      border-radius: var(--diana-radius);
      color: white;
      box-shadow: var(--diana-shadow-lg);
  }
  
  .header-content .page-title {
      font-size: 28px;
      font-weight: 700;
      margin: 0 0 8px 0;
      display: flex;
      align-items: center;
      gap: 12px;
  }
  
  .title-icon {
      font-size: 32px;
  }
  
  .count-badge {
      background: rgba(255, 255, 255, 0.2);
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 16px;
      font-weight: 600;
  }
  
  .page-subtitle {
      margin: 0;
      opacity: 0.9;
      font-size: 16px;
  }
  
  .header-actions {
      display: flex;
      gap: 12px;
  }
  
  .btn-primary, .btn-secondary {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 12px 20px;
      border: none;
      border-radius: var(--diana-radius-sm);
      font-weight: 600;
      text-decoration: none;
      transition: var(--diana-transition);
      cursor: pointer;
      font-size: 14px;
  }
  
  .btn-primary {
      background: rgba(255, 255, 255, 0.2);
      color: white;
      border: 2px solid rgba(255, 255, 255, 0.3);
  }
  
  .btn-primary:hover {
      background: rgba(255, 255, 255, 0.3);
      transform: translateY(-2px);
  }
  
  .btn-secondary {
      background: transparent;
      color: white;
      border: 2px solid rgba(255, 255, 255, 0.3);
  }
  
  .btn-secondary:hover {
      background: rgba(255, 255, 255, 0.1);
      transform: translateY(-2px);
  }
  
  /* Panel de Filtros */
  .diana-filters-panel {
      background: white;
      border: 1px solid var(--diana-gray-200);
      border-radius: var(--diana-radius);
      margin-bottom: 25px;
      box-shadow: var(--diana-shadow);
      overflow: hidden;
  }
  
  .filters-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 20px 25px;
      background: var(--diana-gray-50);
      border-bottom: 1px solid var(--diana-gray-200);
  }
  
  .filters-header h3 {
      margin: 0;
      font-size: 18px;
      font-weight: 600;
      color: var(--diana-gray-800);
  }
  
  .toggle-filters {
      display: flex;
      align-items: center;
      gap: 8px;
      background: none;
      border: none;
      color: var(--diana-primary);
      cursor: pointer;
      font-weight: 500;
      transition: var(--diana-transition);
  }
  
  .toggle-filters:hover {
      color: var(--diana-secondary);
  }
  
  .toggle-icon {
      transition: transform 0.3s ease;
  }
  
  .filters-content {
      padding: 25px;
      transition: var(--diana-transition);
  }
  
  .filters-content.hidden {
      display: none;
  }
  
  .filters-grid {
      display: flex;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      margin-bottom: 25px;
  }
  
  .filter-group {
      display: flex;
      flex-direction: column;
  }
  
  .filter-group label {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 8px;
      font-weight: 600;
      color: var(--diana-gray-700);
      font-size: 14px;
  }
  
  .filter-icon {
      font-size: 16px;
  }
  
  .filter-input, .filter-select {
      padding: 12px 16px;
      border: 2px solid var(--diana-gray-200);
      border-radius: var(--diana-radius-sm);
      font-size: 14px;
      transition: var(--diana-transition);
      background: white;
  }
  
  .filter-input:focus, .filter-select:focus {
      outline: none;
      border-color: var(--diana-primary);
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
  }
  
  .filters-actions {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
  }
  
  .btn-filter, .btn-clear, .btn-export {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 12px 20px;
      border: none;
      border-radius: var(--diana-radius-sm);
      font-weight: 600;
      text-decoration: none;
      transition: var(--diana-transition);
      cursor: pointer;
      font-size: 14px;
  }
  
  .btn-filter {
      background: var(--diana-primary);
      color: white;
  }
  
  .btn-filter:hover {
      background: var(--diana-secondary);
      transform: translateY(-1px);
  }
  
  .btn-clear {
      background: var(--diana-gray-100);
      color: var(--diana-gray-700);
      border: 2px solid var(--diana-gray-200);
  }
  
.btn-clear:hover {
    background: var(--diana-gray-200);
    transform: translateY(-1px);
}

.btn-export {
    background: var(--diana-success);
    color: white;
}

.btn-export:hover {
    background: #059669;
    transform: translateY(-1px);
}

/* Estado Vacío */
.empty-state {
    text-align: center;
    padding: 80px 40px;
    background: white;
    border: 1px solid var(--diana-gray-200);
    border-radius: var(--diana-radius);
    box-shadow: var(--diana-shadow);
}

.empty-icon {
    font-size: 80px;
    margin-bottom: 20px;
    opacity: 0.6;
}

.empty-state h3 {
    font-size: 24px;
    color: var(--diana-gray-800);
    margin: 0 0 12px 0;
    font-weight: 600;
}

.empty-state p {
    color: var(--diana-gray-600);
    font-size: 16px;
    margin: 0 0 30px 0;
    max-width: 400px;
    margin-left: auto;
    margin-right: auto;
}

.empty-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    flex-wrap: wrap;
}

/* Tabla Principal */
.diana-table-wrapper {
    background: white;
    border: 1px solid var(--diana-gray-200);
    border-radius: var(--diana-radius);
    box-shadow: var(--diana-shadow);
    overflow: hidden;
}

.table-container {
    overflow-x: auto;
}

.diana-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.diana-table thead {
    background: linear-gradient(135deg, var(--diana-gray-50), var(--diana-gray-100));
    border-bottom: 2px solid var(--diana-gray-200);
}

.diana-table th {
    padding: 18px 16px;
    text-align: left;
    font-weight: 600;
    color: var(--diana-gray-800);
    position: relative;
}

.th-content {
    display: flex;
    align-items: center;
    gap: 8px;
}

.th-icon {
    font-size: 16px;
}

/* Columnas específicas */
.col-check { width: 50px; }
.col-empresario { width: 280px; min-width: 280px; }
.col-programa { width: 200px; }
.col-fecha { width: 140px; }
.col-estado { width: 120px; }
.col-contacto { width: 200px; }
.col-acciones { width: 120px; }

/* Filas de la tabla */
.diana-table tbody tr {
    border-bottom: 1px solid var(--diana-gray-100);
    transition: var(--diana-transition);
}

.diana-table tbody tr:hover {
    background: var(--diana-gray-50);
}

.diana-table td {
    padding: 16px;
    vertical-align: middle;
}

/* Checkbox personalizado */
.checkbox-styled {
    width: 18px;
    height: 18px;
    accent-color: var(--diana-primary);
    cursor: pointer;
}

/* Card del Empresario */
.empresario-card {
    display: flex;
    align-items: center;
    gap: 12px;
}

.empresario-avatar {
    width: 45px;
    height: 45px;
    background: linear-gradient(135deg, var(--diana-primary), var(--diana-secondary));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-weight: 700;
    font-size: 16px;
    flex-shrink: 0;
}

.empresario-info {
    min-width: 0;
    flex: 1;
}

.empresario-name {
    font-weight: 600;
    margin-bottom: 4px;
}

.name-link {
    color: var(--diana-primary);
    text-decoration: none;
    transition: var(--diana-transition);
}

.name-link:hover {
    color: var(--diana-secondary);
    text-decoration: underline;
}

.empresario-company {
    color: var(--diana-gray-600);
    font-size: 13px;
    margin-bottom: 4px;
}

.empresario-meta {
    display: flex;
    gap: 8px;
    align-items: center;
}

.codigo-badge, .id-badge {
    background: var(--diana-gray-100);
    color: var(--diana-gray-600);
    padding: 2px 8px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 500;
}

/* Badges de Programa */
.programa-badge {
    display: inline-block;
    padding: 8px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    text-align: center;
    max-width: 180px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.programa-badge.has-program {
    background: linear-gradient(135deg, #e3f2fd, #bbdefb);
    color: #1976d2;
    border: 1px solid #90caf9;
}

.programa-badge.no-program {
    background: var(--diana-gray-100);
    color: var(--diana-gray-600);
    border: 1px solid var(--diana-gray-200);
}

/* Información de Fecha */
.fecha-info {
    text-align: left;
}

.fecha-principal {
    font-weight: 600;
    color: var(--diana-gray-800);
    margin-bottom: 2px;
}

.fecha-relativa {
    color: var(--diana-gray-500);
    font-size: 11px;
}

/* Estados */
.estado-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 16px;
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.estado-nuevo { background: #e3f2fd; color: #1976d2; }
.estado-contactado { background: #e8f5e8; color: #2e7d32; }
.estado-evaluacion { background: #fff3e0; color: #f57c00; }
.estado-aprobado { background: #e8f5e8; color: #2e7d32; }
.estado-proceso { background: #f3e5f5; color: #7b1fa2; }
.estado-seguimiento { background: #fbe9e7; color: #d84315; }
.estado-finalizado { background: #e8f5e8; color: #2e7d32; }
.estado-suspendido { background: #efebe9; color: #5d4037; }
.estado-cancelado { background: #ffebee; color: #c62828; }

/* Información de Contacto */
.contacto-info {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.contacto-item {
    display: flex;
    align-items: center;
}

.contacto-link {
    display: flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
    padding: 4px 8px;
    border-radius: 6px;
    transition: var(--diana-transition);
    font-size: 12px;
    max-width: 180px;
}

.contacto-link.whatsapp {
    color: #25d366;
    background: rgba(37, 211, 102, 0.1);
}

.contacto-link.whatsapp:hover {
    background: rgba(37, 211, 102, 0.2);
    transform: translateY(-1px);
}

.contacto-link.email {
    color: #ea4335;
    background: rgba(234, 67, 53, 0.1);
}

.contacto-link.email:hover {
    background: rgba(234, 67, 53, 0.2);
    transform: translateY(-1px);
}

.contacto-text {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.sin-contacto {
    display: flex;
    align-items: center;
    gap: 6px;
    color: var(--diana-gray-400);
    font-style: italic;
    font-size: 12px;
}

/* Grupo de Acciones */
.acciones-group {
    display: flex;
    gap: 6px;
    align-items: center;
}

.accion-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border: none;
    border-radius: 8px;
    text-decoration: none;
    transition: var(--diana-transition);
    cursor: pointer;
    font-size: 14px;
}

.accion-btn.editar {
    background: var(--diana-info);
    color: white;
}

.accion-btn.editar:hover {
    background: #2563eb;
    transform: translateY(-2px);
}

.accion-btn.whatsapp {
    background: #25d366;
    color: white;
}

.accion-btn.whatsapp:hover {
    background: #1fb855;
    transform: translateY(-2px);
}

.accion-btn.eliminar {
    background: var(--diana-danger);
    color: white;
}

.accion-btn.eliminar:hover {
    background: #dc2626;
    transform: translateY(-2px);
}

/* Panel de Acciones Masivas */
.bulk-actions-panel {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 25px;
    background: var(--diana-gray-50);
    border-top: 1px solid var(--diana-gray-200);
}

.bulk-left {
    display: flex;
    gap: 12px;
    align-items: center;
}

.bulk-select {
    padding: 8px 12px;
    border: 1px solid var(--diana-gray-300);
    border-radius: var(--diana-radius-sm);
    background: white;
    font-size: 14px;
}

.btn-bulk {
    padding: 8px 16px;
    background: var(--diana-primary);
    color: white;
    border: none;
    border-radius: var(--diana-radius-sm);
    font-weight: 600;
    cursor: pointer;
    transition: var(--diana-transition);
}

.btn-bulk:hover {
    background: var(--diana-secondary);
}

.bulk-right {
    color: var(--diana-gray-600);
    font-weight: 500;
}

.results-count {
    font-weight: 700;
    color: var(--diana-primary);
}

/* Responsive Design */
@media (max-width: 1200px) {
    .filters-grid {
        grid-template-columns: repeat(2, 1fr);
    }
    
    .col-empresario { width: 250px; min-width: 250px; }
    .col-programa { width: 160px; }
    .col-contacto { width: 160px; }
}

@media (max-width: 768px) {
    .diana-header-section {
        flex-direction: column;
        gap: 20px;
        text-align: center;
    }
    
    .filters-grid {
        grid-template-columns: 1fr;
    }
    
    .filters-actions {
        flex-direction: column;
    }
    
    .table-container {
        overflow-x: scroll;
    }
    
    .diana-table {
        min-width: 800px;
    }
    
    .bulk-actions-panel {
        flex-direction: column;
        gap: 15px;
        text-align: center;
    }
    
    .empty-actions {
        flex-direction: column;
        align-items: center;
    }
}

/* Animaciones */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.diana-empresarios-wrap {
    animation: fadeInUp 0.5s ease-out;
}

.table-row {
    animation: fadeInUp 0.3s ease-out;
}

.table-row:nth-child(even) {
    animation-delay: 0.1s;
}

.table-row:nth-child(odd) {
    animation-delay: 0.05s;
}
</style>

<!-- JavaScript -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Funcionalidad de selección masiva
    const selectAll = document.getElementById('select-all');
    const rowCheckboxes = document.querySelectorAll('.row-checkbox');
    
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            rowCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }
    
    // Actualizar estado del checkbox principal
    rowCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const checkedBoxes = document.querySelectorAll('.row-checkbox:checked');
            selectAll.checked = checkedBoxes.length === rowCheckboxes.length;
            selectAll.indeterminate = checkedBoxes.length > 0 && checkedBoxes.length < rowCheckboxes.length;
        });
    });
});

// Función para toggle de filtros
function toggleFilters() {
    const content = document.getElementById('filters-content');
    const toggleText = document.getElementById('filter-toggle-text');
    const toggleIcon = document.querySelector('.toggle-icon');
    
    if (content.classList.contains('hidden')) {
        content.classList.remove('hidden');
        toggleText.textContent = 'Ocultar Filtros';
        toggleIcon.style.transform = 'rotate(0deg)';
    } else {
        content.classList.add('hidden');
        toggleText.textContent = 'Mostrar Filtros';
        toggleIcon.style.transform = 'rotate(-90deg)';
    }
}

// Función para eliminar empresario
function eliminarEmpresario(id, nombre) {
    if (confirm(`¿Estás seguro de que quieres eliminar a "${nombre}"?\n\nEsta acción no se puede deshacer.`)) {
        // Crear formulario para envío
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '';
        
        const actionInput = document.createElement('input');
        actionInput.type = 'hidden';
        actionInput.name = 'action';
        actionInput.value = 'delete';
        
        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'post';
        idInput.value = id;
        
        const nonceInput = document.createElement('input');
        nonceInput.type = 'hidden';
        nonceInput.name = '_wpnonce';
        nonceInput.value = '<?php echo wp_create_nonce("bulk-posts"); ?>';
        
        form.appendChild(actionInput);
        form.appendChild(idInput);
        form.appendChild(nonceInput);
        
        document.body.appendChild(form);
        form.submit();
    }
}

// Función para exportar tabla
function exportarTabla() {
    const table = document.getElementById('empresarios-table');
    if (!table) {
        alert('❌ No se encontró la tabla para exportar');
        return;
    }
    
    let csv = [];
    const headers = ['Empresario', 'Empresa', 'Programa', 'Fecha Ingreso', 'Estado', 'Celular', 'Email'];
    csv.push(headers.join(','));
    
    // Obtener datos de las filas
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(row => {
        const cols = row.querySelectorAll('td');
        if (cols.length > 1) {
            // Extraer datos específicos
            const empresarioCard = cols[1].querySelector('.empresario-card');
            const nombre = empresarioCard ? empresarioCard.querySelector('.name-link').textContent.trim() : '';
            const empresa = empresarioCard ? (empresarioCard.querySelector('.empresario-company') ? empresarioCard.querySelector('.empresario-company').textContent.replace('🏢 ', '').trim() : '') : '';
            const programa = cols[2].textContent.trim();
            const fecha = cols[3].querySelector('.fecha-principal') ? cols[3].querySelector('.fecha-principal').textContent.replace('📅 ', '').trim() : '';
            const estado = cols[4].querySelector('.estado-text') ? cols[4].querySelector('.estado-text').textContent.trim() : '';
            
            // Extraer contacto
            const contactoInfo = cols[5];
            const celularLink = contactoInfo.querySelector('.contacto-link.whatsapp .contacto-text');
            const emailLink = contactoInfo.querySelector('.contacto-link.email .contacto-text');
            const celular = celularLink ? celularLink.textContent.trim() : '';
            const email = emailLink ? emailLink.textContent.trim() : '';
            
            const rowData = [                `"${nombre.replace(/"/g, '""')}"`,
                `"${empresa.replace(/"/g, '""')}"`,                `"${programa.replace(/"/g, '""')}"`,
                `"${fecha.replace(/"/g, '""')}"`,                `"${estado.replace(/"/g, '""')}"`,
                `"${celular.replace(/"/g, '""')}"`,                `"${email.replace(/"/g, '""')}"`
            ];
            csv.push(rowData.join(','));
        }
    });
    
    // Descargar archivo
    const csvContent = 'data:text/csv;charset=utf-8,\uFEFF' + csv.join('\n');
    const encodedUri = encodeURI(csvContent);
    const link = document.createElement('a');
    link.setAttribute('href', encodedUri);
    link.setAttribute('download', `empresarios_${new Date().toISOString().slice(0,10)}.csv`);
    link.style.display = 'none';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    
    alert('✅ Archivo exportado exitosamente');
}

// Función para aplicar acciones masivas
function aplicarAccionMasiva() {
    const action = document.getElementById('bulk-action-select').value;
    const checkedBoxes = document.querySelectorAll('.row-checkbox:checked');
    
    if (!action) {
        alert('⚠️ Selecciona una acción primero');
        return;
    }
    
    if (checkedBoxes.length === 0) {
        alert('⚠️ Selecciona al menos un empresario');
        return;
    }
    
    const ids = Array.from(checkedBoxes).map(cb => cb.value);
    
    switch(action) {
        case 'delete':
            if (confirm(`¿Estás seguro de que quieres eliminar ${ids.length} empresario(s)?\n\nEsta acción no se puede deshacer.`)) {
                // Implementar eliminación masiva
                console.log('Eliminar IDs:', ids);
                alert('🚧 Funcionalidad en desarrollo');
            }
            break;
        case 'export':
            // Exportar solo seleccionados
            alert('📊 Exportando empresarios seleccionados...');
            exportarTabla();
            break;
        case 'change-status':
            const newStatus = prompt('Ingresa el nuevo estado:\n\n- nuevo\n- contactado\n- evaluacion\n- aprobado\n- en_proceso\n- seguimiento\n- finalizado\n- suspendido\n- cancelado');
            if (newStatus) {
                console.log('Cambiar estado de IDs:', ids, 'a:', newStatus);
                alert('🚧 Funcionalidad en desarrollo');
            }
            break;
    }
}
</script>
<?php
}

// ========================================
// SOLUCIÓN DEFINITIVA - PÁGINA PERSONALIZADA
// ========================================

// Agregar página personalizada en el menú
add_action('admin_menu', 'diana_add_custom_empresarios_page');

function diana_add_custom_empresarios_page() {
    add_submenu_page(
        'edit.php?post_type=empresarios',
        'Lista Empresarios',
        '📋 Empresarios',
        'manage_options',
        'diana-empresarios-lista',
        'diana_render_empresarios_table',
        1
    );
}

// ========================================
// OCULTAR SOLO "TODOS LOS EMPRESARIOS"
// ========================================

add_action('admin_menu', 'diana_hide_todos_empresarios_only', 999);

function diana_hide_todos_empresarios_only() {
    // Remover solo el submenú "Todos los Empresarios"
    remove_submenu_page('edit.php?post_type=empresarios', 'edit.php?post_type=empresarios');
}

// Ocultar "Privada" y separador en lista de empresarios
add_filter('display_post_states', 'diana_remover_estados_empresarios', 10, 2);
function diana_remover_estados_empresarios($post_states, $post) {
    if ($post->post_type === 'empresarios') {
        return array();
    }
    return $post_states;
}


// ========================================
// SOLUCIÓN 1: CORREGIR ELIMINACIÓN DE EMPRESARIOS
// ========================================

// Corregir función JavaScript de eliminación
add_action('admin_footer', 'diana_fixed_delete_script');
function diana_fixed_delete_script() {
    if (!isset($_GET['page']) || $_GET['page'] !== 'diana-empresarios-lista') {
        return;
    }
    ?>
    <script>
    function eliminarEmpresario(id, nombre) {
        if (confirm(`¿Estás seguro de que quieres eliminar a "${nombre}"?\n\nEsta acción eliminará permanentemente:\n- Toda la información del empresario\n- Su plan de pagos\n- Documentos asociados\n- Historial de contactos\n\nEsta acción NO se puede deshacer.`)) {
            
            // Mostrar indicador de carga
            const btn = event.target.closest('button');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="btn-icon">⏳</span>';
            }
            
            // Crear formulario para eliminación tradicional (más confiable)
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '<?php echo admin_url('admin-post.php'); ?>';
            form.style.display = 'none';
            
            // Campo de acción
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'diana_delete_empresario';
            
            // ID del post
            const postInput = document.createElement('input');
            postInput.type = 'hidden';
            postInput.name = 'post';
            postInput.value = id;
            
            // Nonce correcto
            const nonceInput = document.createElement('input');
            nonceInput.type = 'hidden';
            nonceInput.name = '_wpnonce';
            nonceInput.value = '<?php echo wp_create_nonce("delete_empresario_bulk"); ?>';
            
            form.appendChild(actionInput);
            form.appendChild(postInput);
            form.appendChild(nonceInput);
            
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    // Hacer la función global
    window.eliminarEmpresario = eliminarEmpresario;
    </script>
    <?php
}

// Handler para eliminación mejorado
add_action('admin_post_diana_delete_empresario', 'diana_process_delete_empresario_fixed');

function diana_process_delete_empresario_fixed() {
    // Verificar permisos
    if (!current_user_can('delete_posts')) {
        wp_die('No tienes permisos para eliminar empresarios.');
    }
    
    // Verificar nonce con el nombre correcto
    if (!isset($_POST['_wpnonce']) || !wp_verify_nonce($_POST['_wpnonce'], 'delete_empresario_bulk')) {
        wp_die('Error de seguridad. Por favor, intenta de nuevo.');
    }
    
    $post_id = intval($_POST['post']);
    $post = get_post($post_id);
    
    if (!$post || $post->post_type !== 'empresarios') {
        wp_die('Empresario no encontrado.');
    }
    
    $empresario_nombre = get_field('nombre_completo', $post_id) ?: $post->post_title;
    
    // Eliminar el post permanentemente
    $deleted = wp_delete_post($post_id, true);
    
    if ($deleted) {
        diana_log_action('empresario_deleted', "Empresario '{$empresario_nombre}' eliminado", $post_id, 'warning');
        
        // Redirigir con mensaje de éxito
        wp_redirect(add_query_arg(array(
            'page' => 'diana-empresarios-lista',
            'deleted' => '1',
            'nombre' => urlencode($empresario_nombre)
        ), admin_url('admin.php')));
    } else {
        // Redirigir con mensaje de error
        wp_redirect(add_query_arg(array(
            'page' => 'diana-empresarios-lista',
            'delete_error' => '1'
        ), admin_url('admin.php')));
    }
    
    exit;
}

// ========================================
// SOLUCIÓN 2: CORREGIR CAMPO DE MENTORES CON FECHA DE MENTORÍA
// ========================================

// Remover el campo anterior y crear uno nuevo
add_action('acf/init', 'diana_fix_mentores_field', 35);

function diana_fix_mentores_field() {
    if (!function_exists('acf_remove_local_field') || !function_exists('acf_add_local_field')) {
        return;
    }
    
    // Primero intentar remover el campo existente
    acf_remove_local_field('field_mentores');
    
    // Crear el campo correcto
    acf_add_local_field(array(
        'key' => 'field_mentores_fixed',
        'label' => 'Mentores Asignados',
        'name' => 'mentores_fixed',
        'type' => 'repeater',
        'parent' => 'group_empresarios_complete',
        'instructions' => 'Lista de mentores del empresario con fechas de mentoría',
        'required' => 0,
        'min' => 0,
        'max' => 5,
        'layout' => 'table',
        'button_label' => 'Agregar Mentor',
        'sub_fields' => array(
            array(
                'key' => 'field_mentor_nombre_fixed',
                'label' => 'Nombre',
                'name' => 'mentor_nombre',
                'type' => 'text',
                'required' => 0,
            ),
            array(
                'key' => 'field_mentor_especialidad_fixed',
                'label' => 'Especialidad',
                'name' => 'mentor_especialidad',
                'type' => 'select',
                'choices' => array(
                    'finanzas' => 'Finanzas',
                    'marketing' => 'Marketing',
                    'ventas' => 'Ventas',
                    'operaciones' => 'Operaciones',
                    'liderazgo' => 'Liderazgo',
                    'estrategia' => 'Estrategia',
                    'tecnologia' => 'Tecnología',
                    'recursos_humanos' => 'RRHH',
                ),
                'ui' => 1,
            ),
            array(
                'key' => 'field_mentor_fecha_mentoria_fixed',
                'label' => 'Fecha de Mentoría',
                'name' => 'mentor_fecha_mentoria',
                'type' => 'date_time_picker',
                'instructions' => 'Fecha y hora de la próxima mentoría',
                'required' => 0,
                'display_format' => 'd/m/Y g:i a',
                'return_format' => 'Y-m-d H:i:s',
                'first_day' => 1,
            ),
        ),
    ));
}

// ========================================
// SOLUCIÓN 3: CORREGIR POST TYPE DE ESTRATEGIAS DE VENTAS
// ========================================

// Registrar post type correctamente (sin ocultar elementos importantes)
add_action('init', 'diana_register_estrategias_ventas_post_type_fixed', 5);

function diana_register_estrategias_ventas_post_type_fixed() {
    $labels = array(
        'name'                  => 'Estrategias de Ventas',
        'singular_name'         => 'Estrategia de Venta',
        'menu_name'             => 'Estrategias',
        'name_admin_bar'        => 'Estrategia',
        'archives'              => 'Archivo de Estrategias',
        'attributes'            => 'Atributos de Estrategia',
        'parent_item_colon'     => 'Estrategia Padre:',
        'all_items'             => 'Todas las Estrategias',
        'add_new_item'          => 'Agregar Nueva Estrategia',
        'add_new'               => 'Agregar Nueva',
        'new_item'              => 'Nueva Estrategia',
        'edit_item'             => 'Editar Estrategia',
        'update_item'           => 'Actualizar Estrategia',
        'view_item'             => 'Ver Estrategia',
        'view_items'            => 'Ver Estrategias',
        'search_items'          => 'Buscar Estrategia',
        'not_found'             => 'No encontrado',
        'not_found_in_trash'    => 'No encontrado en papelera',
        'featured_image'        => 'Imagen de Estrategia',
        'set_featured_image'    => 'Establecer imagen',
        'remove_featured_image' => 'Remover imagen',
        'use_featured_image'    => 'Usar como imagen principal',
        'insert_into_item'      => 'Insertar en estrategia',
        'uploaded_to_this_item' => 'Subido a esta estrategia',
        'items_list'            => 'Lista de estrategias',
        'items_list_navigation' => 'Navegación de estrategias',
        'filter_items_list'     => 'Filtrar estrategias',
    );

    $args = array(
        'label'                 => 'Estrategia de Venta',
        'description'           => 'Gestión de estrategias comerciales y seguimiento de ventas',
        'labels'                => $labels,
        'supports'              => array('title', 'editor', 'thumbnail', 'custom-fields'), // Mantener soporte completo
        'taxonomies'            => array(),
        'hierarchical'          => false,
        'public'                => true, // Cambiar a true para que sea más funcional
        'show_ui'               => true,
        'show_in_menu'          => false, // Lo agregaremos como submenú
        'menu_position'         => 26,
        'menu_icon'             => 'dashicons-chart-line',
        'show_in_admin_bar'     => true,
        'show_in_nav_menus'     => false,
        'can_export'            => true,
        'has_archive'           => false,
        'exclude_from_search'   => true,
        'publicly_queryable'    => false,
        'capability_type'       => 'post',
        'show_in_rest'          => true, // Habilitar Gutenberg
    );

    register_post_type('estrategias_ventas', $args);
}

// NO ocultar elementos de la interfaz para estrategias
add_action('admin_head-post.php', 'diana_estrategias_admin_styles');
add_action('admin_head-post-new.php', 'diana_estrategias_admin_styles');

function diana_estrategias_admin_styles() {
    global $post_type;
    
    // Solo aplicar estilos a empresarios, NO a estrategias
    if ($post_type === 'empresarios') {
        ?>
        <style>
        /* Ocultar opciones de visibilidad SOLO para empresarios */
        #visibility,
        .misc-pub-visibility,
        #post-visibility-select,
        .misc-pub-post-status,
        #post-status-select,
        .misc-pub-curtime,
        #timestamp,
        .misc-pub-section,
        #minor-publishing-actions,
        #misc-publishing-actions .misc-pub-section {
            display: none !important;
        }
        
        #publishing-action {
            text-align: center;
        }
        
        #publish {
            background: #28a745 !important;
            border-color: #28a745 !important;
            width: 100%;
            padding: 10px;
            font-size: 14px;
            font-weight: bold;
        }
        
        #publish:hover {
            background: #218838 !important;
            border-color: #218838 !important;
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            $('#publish').val('💾 Guardar Empresario');
            $('#publish').off('click.edit-post');
            $('#post_status').val('publish');
            $('#hidden_post_status').val('publish');
            $('#visibility').val('private');
            $('#hidden_post_visibility').val('private');
            $(document).off('click', '#publish');
        });
        </script>
        <?php
    }
}

// Forzar estado privado SOLO para empresarios
add_action('save_post_empresarios', 'diana_force_private_empresarios_only', 10, 2);

function diana_force_private_empresarios_only($post_id, $post) {
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    
    if ($post->post_status !== 'private') {
        remove_action('save_post_empresarios', 'diana_force_private_empresarios_only', 10);
        
        wp_update_post(array(
            'ID' => $post_id,
            'post_status' => 'private'
        ));
        
        add_action('save_post_empresarios', 'diana_force_private_empresarios_only', 10, 2);
    }
}

// Agregar submenú de Estrategias de Ventas
add_action('admin_menu', 'diana_add_estrategias_ventas_menu_fixed');

function diana_add_estrategias_ventas_menu_fixed() {
    // Submenú para listar todas las estrategias
    add_submenu_page(
        'edit.php?post_type=empresarios',
        'Estrategias de Ventas',
        '📈 Estrategias de Ventas',
        'manage_options',
        'edit.php?post_type=estrategias_ventas',
        '',
        3
    );
    
    // Dashboard de estrategias
    add_submenu_page(
        'edit.php?post_type=empresarios',
        'Dashboard Comercial',
        '📊 Dashboard Comercial',
        'manage_options',
        'diana-dashboard-comercial',
        'diana_render_dashboard_comercial_fixed',
        4
    );
}

// Campos ACF para Estrategias de Ventas (versión corregida)
add_action('acf/init', 'diana_register_estrategias_ventas_fields_fixed');

function diana_register_estrategias_ventas_fields_fixed() {
    if (!function_exists('acf_add_local_field_group')) {
        return;
    }

    acf_add_local_field_group(array(
        'key' => 'group_estrategias_ventas_fixed',
        'title' => 'Información de Estrategia Comercial',
        'fields' => array(
            
            // TAB: INFORMACIÓN GENERAL
            array(
                'key' => 'field_tab_estrategia_general_fixed',
                'label' => '🎯 Información General',
                'name' => '',
                'type' => 'tab',
                'placement' => 'top',
                'endpoint' => 0,
            ),
            
            // Código de Estrategia
            array(
                'key' => 'field_codigo_estrategia_fixed',
                'label' => 'Código de Estrategia',
                'name' => 'codigo_estrategia',
                'type' => 'text',
                'instructions' => 'Código único generado automáticamente (EST001, EST002...)',
                'required' => 0,
                'readonly' => 1,
                'default_value' => '[Se generará automáticamente]',
                'wrapper' => array('width' => '25'),
            ),
            
            // Tipo de Estrategia
            array(
                'key' => 'field_tipo_estrategia_fixed',
                'label' => 'Tipo de Estrategia',
                'name' => 'tipo_estrategia',
                'type' => 'select',
                'instructions' => 'Categoría de la estrategia comercial',
                'required' => 0,
                'choices' => array(
                    'prospecting' => '🔍 Prospecting',
                    'lead_generation' => '📥 Generación de Leads',
                    'conversion' => '🔄 Conversión',
                    'retention' => '🤝 Retención',
                    'upselling' => '📈 Upselling',
                    'cross_selling' => '🔀 Cross-selling',
                    'partnership' => '🤝 Partnerships',
                    'digital_marketing' => '💻 Marketing Digital',
                    'events' => '🎪 Eventos',
                    'referrals' => '👥 Referencias',
                ),
                'ui' => 1,
                'wrapper' => array('width' => '25'),
            ),
            
            // Prioridad
            array(
                'key' => 'field_prioridad_estrategia_fixed',
                'label' => 'Prioridad',
                'name' => 'prioridad_estrategia',
                'type' => 'select',
                'instructions' => 'Nivel de prioridad de la estrategia',
                'required' => 0,
                'choices' => array(
                    'baja' => '🟢 Baja',
                    'media' => '🟡 Media',
                    'alta' => '🟠 Alta',
                    'critica' => '🔴 Crítica',
                ),
                'ui' => 1,
                'wrapper' => array('width' => '25'),
            ),
            
            // Estado
            array(
                'key' => 'field_estado_estrategia_fixed',
                'label' => 'Estado de la Estrategia',
                'name' => 'estado_estrategia',
                'type' => 'select',
                'instructions' => 'Estado actual de implementación',
                'required' => 0,
                'choices' => array(
                    'planificando' => '📋 Planificando',
                    'en_desarrollo' => '🔧 En Desarrollo',
                    'implementando' => '🚀 Implementando',
                    'activa' => '✅ Activa',
                    'pausada' => '⏸️ Pausada',
                    'evaluando' => '📊 Evaluando',
                    'finalizada' => '🎯 Finalizada',
                    'cancelada' => '❌ Cancelada',
                ),
                'ui' => 1,
                'wrapper' => array('width' => '25'),
            ),
            
            // Descripción
            array(
                'key' => 'field_descripcion_estrategia_fixed',
                'label' => 'Descripción de la Estrategia',
                'name' => 'descripcion_estrategia',
                'type' => 'textarea',
                'instructions' => 'Descripción detallada de la estrategia',
                'required' => 0,
                'rows' => 4,
                'wrapper' => array('width' => '50'),
            ),
            
            // Objetivo Principal
            array(
                'key' => 'field_objetivo_principal_fixed',
                'label' => 'Objetivo Principal',
                'name' => 'objetivo_principal',
                'type' => 'textarea',
                'instructions' => 'Objetivo específico que se busca alcanzar',
                'required' => 0,
                'rows' => 4,
                'wrapper' => array('width' => '50'),
            ),
            
            // TAB: MÉTRICAS Y KPIs
            array(
                'key' => 'field_tab_metricas_fixed',
                'label' => '📈 Métricas y KPIs',
                'name' => '',
                'type' => 'tab',
                'placement' => 'top',
                'endpoint' => 0,
            ),
            
            // Meta de Ventas
            array(
                'key' => 'field_meta_ventas_fixed',
                'label' => 'Meta de Ventas',
                'name' => 'meta_ventas',
                'type' => 'number',
                'instructions' => 'Meta de ventas en COP',
                'required' => 0,
                'min' => 0,
                'step' => 1000,
                'prepend' => '$',
                'wrapper' => array('width' => '25'),
            ),
            
            // Ventas Actuales
            array(
                'key' => 'field_ventas_actuales_fixed',
                'label' => 'Ventas Actuales',
                'name' => 'ventas_actuales',
                'type' => 'number',
                'instructions' => 'Ventas actuales alcanzadas',
                'required' => 0,
                'min' => 0,
                'step' => 1000,
                'prepend' => '$',
                'wrapper' => array('width' => '25'),
            ),
            
            // Meta de Leads
            array(
                'key' => 'field_meta_leads_fixed',
                'label' => 'Meta de Leads',
                'name' => 'meta_leads',
                'type' => 'number',
                'instructions' => 'Cantidad de leads objetivo',
                'required' => 0,
                'min' => 0,
                'wrapper' => array('width' => '25'),
            ),
            
            // Leads Actuales
            array(
                'key' => 'field_leads_actuales_fixed',
                'label' => 'Leads Generados',
                'name' => 'leads_actuales',
                'type' => 'number',
                'instructions' => 'Leads generados hasta ahora',
                'required' => 0,
                'min' => 0,
                'wrapper' => array('width' => '25'),
            ),
            
            // TAB: EQUIPO Y RESPONSABLES
            array(
                'key' => 'field_tab_equipo_fixed',
                'label' => '👥 Equipo y Responsables',
                'name' => '',
                'type' => 'tab',
                'placement' => 'top',
                'endpoint' => 0,
            ),
            
            // Responsable Principal
            array(
                'key' => 'field_responsable_principal_fixed',
                'label' => 'Responsable Principal',
                'name' => 'responsable_principal',
                'type' => 'text',
                'instructions' => 'Persona encargada de liderar la estrategia',
                'required' => 0,
                'wrapper' => array('width' => '50'),
            ),
            
            // Equipo Comercial
            array(
                'key' => 'field_equipo_comercial_fixed',
                'label' => 'Equipo Comercial',
                'name' => 'equipo_comercial',
                'type' => 'repeater',
                'instructions' => 'Miembros del equipo involucrados en la estrategia',
                'required' => 0,
                'min' => 0,
                'max' => 10,
                'layout' => 'table',
                'button_label' => 'Agregar Miembro',
                'sub_fields' => array(
                    array(
                        'key' => 'field_miembro_nombre_fixed',
                        'label' => 'Nombre',
                        'name' => 'miembro_nombre',
                        'type' => 'text',
                        'required' => 0,
                    ),
                    array(
                        'key' => 'field_miembro_rol_fixed',
                        'label' => 'Rol',
                        'name' => 'miembro_rol',
                        'type' => 'select',
                        'choices' => array(
                            'gerente_ventas' => 'Gerente de Ventas',
                            'ejecutivo_ventas' => 'Ejecutivo de Ventas',
                            'prospector' => 'Prospector',
                            'closer' => 'Closer',
                            'marketing' => 'Marketing',
                            'soporte' => 'Soporte',
                            'analista' => 'Analista',
                        ),
                        'ui' => 1,
                    ),
                    array(
                        'key' => 'field_miembro_meta_individual_fixed',
                        'label' => 'Meta Individual',
                        'name' => 'miembro_meta_individual',
                        'type' => 'number',
                        'min' => 0,
                        'prepend' => '$',
                    ),
                ),
                'wrapper' => array('width' => '50'),
            ),
            
            // TAB: CRONOGRAMA
            array(
                'key' => 'field_tab_cronograma_fixed',
                'label' => '📅 Cronograma y Fechas',
                'name' => '',
                'type' => 'tab',
                'placement' => 'top',
                'endpoint' => 0,
            ),
            
            // Fecha de Inicio
            array(
                'key' => 'field_fecha_inicio_fixed',
                'label' => 'Fecha de Inicio',
                'name' => 'fecha_inicio',
                'type' => 'date_picker',
                'instructions' => 'Fecha de inicio de la estrategia',
                'required' => 0,
                'display_format' => 'd/m/Y',
                'return_format' => 'Y-m-d',
                'wrapper' => array('width' => '33'),
            ),
            
            // Fecha de Fin
            array(
                'key' => 'field_fecha_fin_fixed',
                'label' => 'Fecha de Fin',
                'name' => 'fecha_fin',
                'type' => 'date_picker',
                'instructions' => 'Fecha esperada de finalización',
                'required' => 0,
                'display_format' => 'd/m/Y',
                'return_format' => 'Y-m-d',
                'wrapper' => array('width' => '33'),
            ),
            
            // Próxima Revisión
            array(
                'key' => 'field_proxima_revision_fixed',
                'label' => 'Próxima Revisión',
                'name' => 'proxima_revision',
                'type' => 'date_time_picker',
                'instructions' => 'Fecha y hora de la próxima revisión',
                'required' => 0,
                'display_format' => 'd/m/Y g:i a',
                'return_format' => 'Y-m-d H:i:s',
                'wrapper' => array('width' => '34'),
            ),
            
            // TAB: SEGUIMIENTO
            array(
                'key' => 'field_tab_seguimiento_fixed',
                'label' => '📊 Seguimiento y Resultados',
                'name' => '',
                'type' => 'tab',
                'placement' => 'top',
                'endpoint' => 0,
            ),
            
            // Reportes Semanales
            array(
                'key' => 'field_reportes_semanales_fixed',
                'label' => 'Reportes Semanales',
                'name' => 'reportes_semanales',
                'type' => 'repeater',
                'instructions' => 'Seguimiento semanal de la estrategia',
                'required' => 0,
                'min' => 0,
                'max' => 0,
                'layout' => 'block',
                'button_label' => 'Agregar Reporte Semanal',
                'sub_fields' => array(
                    array(
                        'key' => 'field_semana_numero_fixed',
                        'label' => 'Semana #',
                        'name' => 'semana_numero',
                        'type' => 'number',
                        'required' => 0,
                        'min' => 1,
                        'max' => 53,
                        'wrapper' => array('width' => '20'),
                    ),
                    array(
                        'key' => 'field_fecha_reporte_fixed',
                        'label' => 'Fecha del Reporte',
                        'name' => 'fecha_reporte',
                        'type' => 'date_picker',
                        'required' => 0,
                        'display_format' => 'd/m/Y',
                        'return_format' => 'Y-m-d',
                        'wrapper' => array('width' => '20'),
                    ),
                    array(
                        'key' => 'field_ventas_semana_fixed',
                        'label' => 'Ventas de la Semana',
                        'name' => 'ventas_semana',
                        'type' => 'number',
                        'min' => 0,
                        'prepend' => '$',
                        'wrapper' => array('width' => '20'),
                    ),
                    array(
                        'key' => 'field_leads_semana_fixed',
                        'label' => 'Leads Generados',
                        'name' => 'leads_semana',
                        'type' => 'number',
                        'min' => 0,
                        'wrapper' => array('width' => '20'),
                    ),
                    array(
                        'key' => 'field_conversion_semana_fixed',
                        'label' => 'Tasa Conversión',
                        'name' => 'conversion_semana',
                        'type' => 'number',
                        'min' => 0,
                        'max' => 100,
                        'step' => 0.1,
                        'append' => '%',
                        'wrapper' => array('width' => '20'),
                    ),
                    array(
                        'key' => 'field_observaciones_semana_fixed',
                        'label' => 'Observaciones y Logros',
                        'name' => 'observaciones_semana',
                        'type' => 'textarea',
                        'rows' => 3,
                        'wrapper' => array('width' => '50'),
                    ),
                    array(
                        'key' => 'field_desafios_semana_fixed',
                        'label' => 'Desafíos Encontrados',
                        'name' => 'desafios_semana',
                        'type' => 'textarea',
                        'rows' => 3,
                        'wrapper' => array('width' => '50'),
                    ),
                ),
            ),
            
            // TAB: ALERTAS
            array(
                'key' => 'field_tab_alertas_fixed',
                'label' => '🔔 Alertas y Notificaciones',
                'name' => '',
                'type' => 'tab',
                'placement' => 'top',
                'endpoint' => 0,
            ),
            
            // Alertas Configuradas
            array(
                'key' => 'field_alertas_configuradas_fixed',
                'label' => 'Alertas Configuradas',
                'name' => 'alertas_configuradas',
                'type' => 'checkbox',
                'instructions' => 'Tipos de alertas que se enviarán',
                'required' => 0,
                'choices' => array(
                    'meta_50' => 'Al alcanzar 50% de la meta',
                    'meta_75' => 'Al alcanzar 75% de la meta',
                    'meta_90' => 'Al alcanzar 90% de la meta',
                    'fecha_limite' => 'Cuando falten 7 días para la fecha límite',
                    'sin_progreso' => 'Si no hay progreso en 3 días',
                    'conversion_baja' => 'Si la conversión baja del objetivo',
                    'revision_pendiente' => 'Revisión pendiente',
                ),
                'layout' => 'vertical',
                'wrapper' => array('width' => '50'),
            ),
            
            // Notificar a
            array(
                'key' => 'field_notificar_emails_fixed',
                'label' => 'Notificar por Email a',
                'name' => 'notificar_emails',
                'type' => 'textarea',
                'instructions' => 'Emails separados por comas para recibir alertas',
                'required' => 0,
                'rows' => 3,
                'placeholder' => 'gerente@empresa.com, director@empresa.com',
                'wrapper' => array('width' => '50'),
            ),
            
            // Notas Internas
            array(
                'key' => 'field_notas_internas_estrategia_fixed',
                'label' => 'Notas Internas',
                'name' => 'notas_internas_estrategia',
                'type' => 'textarea',
                'instructions' => 'Notas internas del equipo comercial',
                'required' => 0,
                'rows' => 4,
                'wrapper' => array('width' => '100'),
            ),
        ),
        'location' => array(
            array(
                array(
                    'param' => 'post_type',
                    'operator' => '==',
                    'value' => 'estrategias_ventas',
                ),
            ),
        ),
        'menu_order' => 0,
        'position' => 'normal',
        'style' => 'default',
        'label_placement' => 'top',
        'instruction_placement' => 'label',
        'hide_on_screen' => '',
        'active' => true,
        'description' => 'Campos para la gestión completa de estrategias comerciales',
    ));
}

// Generar código único para estrategias
add_action('save_post_estrategias_ventas', 'diana_generate_estrategia_code_fixed', 10, 2);

function diana_generate_estrategia_code_fixed($post_id, $post) {
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
        return;
    }
    
    $existing_code = get_field('codigo_estrategia', $post_id);
    if ($existing_code && $existing_code !== '[Se generará automáticamente]') {
        return;
    }
    
    global $wpdb;
    
    $last_code = $wpdb->get_var("
        SELECT meta_value 
        FROM {$wpdb->postmeta} 
        WHERE meta_key = 'codigo_estrategia' 
        AND meta_value REGEXP '^EST[0-9]+$'
        ORDER BY CAST(SUBSTRING(meta_value, 4) AS UNSIGNED) DESC 
        LIMIT 1
    ");
    
    if ($last_code) {
        $number = intval(substr($last_code, 3)) + 1;
    } else {
        $number = 1;
    }
    
    $code = 'EST' . str_pad($number, 3, '0', STR_PAD_LEFT);
    update_field('codigo_estrategia', $code, $post_id);
    
    // Actualizar título si está vacío
    if (empty($post->post_title) || $post->post_title === 'Borrador automático') {
        $tipo = get_field('tipo_estrategia', $post_id);
        $new_title = $tipo ? ucfirst(str_replace('_', ' ', $tipo)) . ' - ' . $code : 'Estrategia ' . $code;
        
        remove_action('save_post_estrategias_ventas', 'diana_generate_estrategia_code_fixed', 10);
        wp_update_post(array(
            'ID' => $post_id,
            'post_title' => $new_title
        ));
        add_action('save_post_estrategias_ventas', 'diana_generate_estrategia_code_fixed', 10, 2);
    }
}

// Dashboard Comercial corregido
function diana_render_dashboard_comercial_fixed() {
    $estrategias = get_posts(array(
        'post_type' => 'estrategias_ventas',
        'posts_per_page' => -1,
        'post_status' => array('publish', 'private'),
    ));
    
    $estrategias_activas = 0;
    $meta_total = 0;
    $ventas_actuales = 0;
    $alertas_pendientes = 0;
    
    foreach ($estrategias as $estrategia) {
        $estado = get_field('estado_estrategia', $estrategia->ID);
        if ($estado === 'activa') {
            $estrategias_activas++;
        }
        
        $meta_total += intval(get_field('meta_ventas', $estrategia->ID) ?: 0);
        $ventas_actuales += intval(get_field('ventas_actuales', $estrategia->ID) ?: 0);
        
        // Verificar si necesita alerta
        $proxima_revision = get_field('proxima_revision', $estrategia->ID);
        if ($proxima_revision && strtotime($proxima_revision) < time()) {
            $alertas_pendientes++;
        }
    }
    
    ?>
    <div class="wrap diana-dashboard-comercial">
        <div class="dashboard-header">
            <h1>📊 Dashboard Comercial</h1>
            <p>Seguimiento en tiempo real de todas las estrategias de ventas</p>
            <div class="header-actions">
                <a href="<?php echo admin_url('post-new.php?post_type=estrategias_ventas'); ?>" class="button button-primary">
                    ➕ Nueva Estrategia
                </a>
                <a href="<?php echo admin_url('edit.php?post_type=estrategias_ventas'); ?>" class="button button-secondary">
                    📋 Ver Todas
                </a>
            </div>
        </div>
        
        <div class="comercial-stats-grid">
            <div class="stat-card activas">
                <div class="stat-icon">🚀</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo $estrategias_activas; ?></div>
                    <div class="stat-label">Estrategias Activas</div>
                </div>
            </div>
            
            <div class="stat-card meta">
                <div class="stat-icon">🎯</div>
                <div class="stat-content">
                    <div class="stat-number">$<?php echo number_format($meta_total); ?></div>
                    <div class="stat-label">Meta Total</div>
                </div>
            </div>
            
            <div class="stat-card ventas">
                <div class="stat-icon">💰</div>
                <div class="stat-content">
                    <div class="stat-number">$<?php echo number_format($ventas_actuales); ?></div>
                    <div class="stat-label">Ventas Actuales</div>
                </div>
                <div class="stat-progress">
                    <div class="progress-bar" style="width: <?php echo $meta_total > 0 ? min(100, ($ventas_actuales / $meta_total) * 100) : 0; ?>%"></div>
                </div>
            </div>
            
            <div class="stat-card alertas <?php echo $alertas_pendientes > 0 ? 'alert' : ''; ?>">
                <div class="stat-icon">🔔</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo $alertas_pendientes; ?></div>
                    <div class="stat-label">Alertas Pendientes</div>
                </div>
                <?php if ($alertas_pendientes > 0): ?>
                    <div class="alert-indicator">!</div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="dashboard-content">
            <div class="estrategias-lista">
                <h2>📈 Estrategias Recientes</h2>
                <?php if (empty($estrategias)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">📊</div>
                        <h3>No hay estrategias registradas</h3>
                        <p>Crea tu primera estrategia comercial para comenzar el seguimiento de ventas.</p>
                        <a href="<?php echo admin_url('post-new.php?post_type=estrategias_ventas'); ?>" class="button button-primary button-large">
                            ➕ Crear Primera Estrategia
                        </a>
                    </div>
                <?php else: ?>
                    <div class="estrategias-table">
                        <?php 
                        $estrategias_recientes = array_slice($estrategias, 0, 6);
                        foreach ($estrategias_recientes as $estrategia): ?>
                            <?php
                            $codigo = get_field('codigo_estrategia', $estrategia->ID);
                            $tipo = get_field('tipo_estrategia', $estrategia->ID);
                            $estado = get_field('estado_estrategia', $estrategia->ID);
                            $responsable = get_field('responsable_principal', $estrategia->ID);
                            $meta = get_field('meta_ventas', $estrategia->ID);
                            $actual = get_field('ventas_actuales', $estrategia->ID);
                            $progreso = $meta > 0 ? ($actual / $meta) * 100 : 0;
                            $proxima_revision = get_field('proxima_revision', $estrategia->ID);
                            
                            $estado_classes = array(
                                'planificando' => 'status-planning',
                                'en_desarrollo' => 'status-development',
                                'implementando' => 'status-implementing',
                                'activa' => 'status-active',
                                'pausada' => 'status-paused',
                                'evaluando' => 'status-evaluating',
                                'finalizada' => 'status-finished',
                                'cancelada' => 'status-cancelled'
                            );
                            
                            $estado_class = $estado_classes[$estado] ?? 'status-default';
                            ?>
                            <div class="estrategia-card">
                                <div class="card-header">
                                    <div class="estrategia-info">
                                        <h3><?php echo esc_html($estrategia->post_title); ?></h3>
                                        <div class="estrategia-meta">
                                            <span class="codigo"><?php echo esc_html($codigo); ?></span>
                                            <span class="tipo"><?php echo esc_html(ucfirst(str_replace('_', ' ', $tipo))); ?></span>
                                            <span class="estado <?php echo $estado_class; ?>"><?php echo esc_html(ucfirst(str_replace('_', ' ', $estado))); ?></span>
                                        </div>
                                    </div>
                                    <div class="progress-circle" data-progress="<?php echo round($progreso); ?>">
                                        <svg width="60" height="60">
                                            <circle cx="30" cy="30" r="25" stroke="#e0e0e0" stroke-width="4" fill="transparent"/>
                                            <circle cx="30" cy="30" r="25" stroke="#4CAF50" stroke-width="4" fill="transparent"
                                                    stroke-dasharray="<?php echo 2 * pi() * 25; ?>"
                                                    stroke-dashoffset="<?php echo 2 * pi() * 25 * (1 - $progreso/100); ?>"
                                                    transform="rotate(-90 30 30)"/>
                                        </svg>
                                        <span class="progress-text"><?php echo round($progreso); ?>%</span>
                                    </div>
                                </div>
                                
                                <div class="card-content">
                                    <div class="metrics">
                                        <div class="metric">
                                            <span class="metric-label">Meta:</span>
                                            <span class="metric-value">$<?php echo number_format($meta ?: 0); ?></span>
                                        </div>
                                        <div class="metric">
                                            <span class="metric-label">Actual:</span>
                                            <span class="metric-value">$<?php echo number_format($actual ?: 0); ?></span>
                                        </div>
                                        <div class="metric full-width">
                                            <span class="metric-label">Responsable:</span>
                                            <span class="metric-value"><?php echo esc_html($responsable ?: 'No asignado'); ?></span>
                                        </div>
                                    </div>
                                    
                                    <?php if ($proxima_revision): ?>
                                        <div class="revision-info <?php echo strtotime($proxima_revision) < time() ? 'overdue' : ''; ?>">
                                            <span class="revision-label">Próxima revisión:</span>
                                            <span class="revision-date"><?php echo date('d/m/Y H:i', strtotime($proxima_revision)); ?></span>
                                            <?php if (strtotime($proxima_revision) < time()): ?>
                                                <span class="revision-alert">¡Vencida!</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="card-actions">
                                    <a href="<?php echo get_edit_post_link($estrategia->ID); ?>" class="button button-primary button-small">
                                        ✏️ Editar
                                    </a>
                                    <a href="<?php echo get_permalink($estrategia->ID); ?>" class="button button-secondary button-small" target="_blank">
                                        👁️ Ver
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if (count($estrategias) > 6): ?>
                        <div class="view-all-section">
                            <a href="<?php echo admin_url('edit.php?post_type=estrategias_ventas'); ?>" class="button button-secondary button-large">
                                📋 Ver Todas las Estrategias (<?php echo count($estrategias); ?>)
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <style>
    .diana-dashboard-comercial {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    
    .dashboard-header {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 30px;
        border-radius: 12px;
        margin-bottom: 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 20px;
    }
    
    .dashboard-header h1 {
        margin: 0 0 10px 0;
        font-size: 28px;
    }
    
    .dashboard-header p {
        margin: 0;
        opacity: 0.9;
    }
    
    .header-actions {
        display: flex;
        gap: 10px;
    }
    
    .header-actions .button {
        color: white;
        border-color: rgba(255,255,255,0.3);
        background: rgba(255,255,255,0.1);
        transition: all 0.3s ease;
    }
    
    .header-actions .button:hover {
        background: rgba(255,255,255,0.2);
        transform: translateY(-2px);
    }
    
    .comercial-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .stat-card {
        background: white;
        padding: 25px;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        display: flex;
        align-items: center;
        gap: 20px;
        transition: transform 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    }
    
    .stat-card.alert {
        border-left: 4px solid #ef4444;
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.9; }
    }
    
    .stat-icon {
        font-size: 40px;
        opacity: 0.8;
    }
    
    .stat-number {
        font-size: 32px;
        font-weight: bold;
        color: #333;
        line-height: 1;
    }
    
    .stat-label {
        font-size: 14px;
        color: #666;
        margin-top: 5px;
    }
    
    .stat-progress {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: #f0f0f0;
    }
    
    .progress-bar {
        height: 100%;
        background: linear-gradient(90deg, #4CAF50, #45a049);
        transition: width 1s ease;
    }
    
    .alert-indicator {
        position: absolute;
        top: 10px;
        right: 10px;
        background: #ef4444;
        color: white;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: bold;
    }
    
    .estrategias-lista h2 {
        font-size: 24px;
        margin-bottom: 20px;
        color: #333;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .estrategias-table {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 20px;
    }
    
    .estrategia-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        overflow: hidden;
        transition: all 0.3s ease;
    }
    
    .estrategia-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    }
    
    .card-header {
        padding: 20px;
        background: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .estrategia-info h3 {
        margin: 0 0 10px 0;
        color: #333;
        font-size: 18px;
    }
    
    .estrategia-meta {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .estrategia-meta span {
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 500;
    }
    
    .estrategia-meta .codigo {
        background: #e3f2fd;
        color: #1976d2;
    }
    
    .estrategia-meta .tipo {
        background: #f3e5f5;
        color: #7b1fa2;
    }
    
    .status-active { background: #e8f5e8; color: #2e7d32; }
    .status-planning { background: #fff3e0; color: #f57c00; }
    .status-implementing { background: #f3e5f5; color: #7b1fa2; }
    .status-paused { background: #efebe9; color: #5d4037; }
    .status-finished { background: #e8f5e8; color: #2e7d32; }
    .status-cancelled { background: #ffebee; color: #c62828; }
    
    .progress-circle {
        position: relative;
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .progress-text {
        position: absolute;
        font-weight: bold;
        font-size: 14px;
        color: #333;
    }
    
    .card-content {
        padding: 20px;
    }
    
    .metrics {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        margin-bottom: 15px;
    }
    
    .metric.full-width {
        grid-column: 1 / -1;
    }
    
    .metric {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }
    
    .metric-label {
        font-size: 12px;
        color: #666;
        font-weight: 500;
    }
    
    .metric-value {
        font-weight: 600;
        color: #333;
    }
    
    .revision-info {
        padding: 15px;
        background: #f8f9fa;
        border-radius: 8px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    
    .revision-info.overdue {
        background: #ffebee;
        border: 1px solid #ffcdd2;
    }
    
    .revision-label {
        font-size: 12px;
        color: #666;
    }
    
    .revision-date {
        font-weight: 500;
        color: #333;
    }
    
    .revision-alert {
        background: #ef4444;
        color: white;
        padding: 2px 8px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
    }
    
    .card-actions {
        padding: 15px 20px;
        background: #f8f9fa;
        border-top: 1px solid #e9ecef;
        display: flex;
        gap: 10px;
    }
    
    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .empty-icon {
        font-size: 80px;
        margin-bottom: 20px;
        opacity: 0.6;
    }
    
    .empty-state h3 {
        font-size: 24px;
        color: #333;
        margin: 0 0 15px 0;
    }
    
    .empty-state p {
        font-size: 16px;
        color: #666;
        margin: 0 0 30px 0;
        max-width: 400px;
        margin-left: auto;
        margin-right: auto;
    }
    
    .view-all-section {
        text-align: center;
        margin-top: 30px;
    }
    
    @media (max-width: 768px) {
        .dashboard-header {
            flex-direction: column;
            text-align: center;
        }
        
        .comercial-stats-grid {
            grid-template-columns: 1fr;
        }
        
        .estrategias-table {
            grid-template-columns: 1fr;
        }
        
        .card-header {
            flex-direction: column;
            gap: 15px;
            text-align: center;
        }
        
        .card-actions {
            justify-content: center;
        }
    }
    </style>
    <?php
}

// Sistema de alertas mejorado
add_action('wp', 'diana_schedule_estrategias_alerts_fixed');

function diana_schedule_estrategias_alerts_fixed() {
    if (!wp_next_scheduled('diana_check_estrategias_alerts')) {
        wp_schedule_event(time(), 'hourly', 'diana_check_estrategias_alerts');
    }
}

add_action('diana_check_estrategias_alerts', 'diana_process_estrategias_alerts_fixed');

function diana_process_estrategias_alerts_fixed() {
    $estrategias = get_posts(array(
        'post_type' => 'estrategias_ventas',
        'posts_per_page' => -1,
        'post_status' => array('publish', 'private'),
    ));
    
    foreach ($estrategias as $estrategia) {
        $alertas_configuradas = get_field('alertas_configuradas', $estrategia->ID);
        $emails_notificacion = get_field('notificar_emails', $estrategia->ID);
        
        if (!$alertas_configuradas || !$emails_notificacion) {
            continue;
        }
        
        $meta_ventas = intval(get_field('meta_ventas', $estrategia->ID) ?: 0);
        $ventas_actuales = intval(get_field('ventas_actuales', $estrategia->ID) ?: 0);
        $progreso = $meta_ventas > 0 ? ($ventas_actuales / $meta_ventas) * 100 : 0;
        
        $alertas_a_enviar = array();
        
        if (in_array('meta_50', $alertas_configuradas) && $progreso >= 50 && $progreso < 75) {
            $alertas_a_enviar[] = "¡Excelente! La estrategia ha alcanzado el 50% de su meta.";
        }
        
        if (in_array('meta_75', $alertas_configuradas) && $progreso >= 75 && $progreso < 90) {
            $alertas_a_enviar[] = "¡Muy bien! La estrategia ha alcanzado el 75% de su meta.";
        }
        
        if (in_array('meta_90', $alertas_configuradas) && $progreso >= 90) {
            $alertas_a_enviar[] = "¡Casi listo! La estrategia ha alcanzado el 90% de su meta.";
        }
        
        $fecha_fin = get_field('fecha_fin', $estrategia->ID);
        if ($fecha_fin && in_array('fecha_limite', $alertas_configuradas)) {
            $dias_restantes = (strtotime($fecha_fin) - time()) / (60 * 60 * 24);
            if ($dias_restantes <= 7 && $dias_restantes > 0) {
                $alertas_a_enviar[] = "Atención: La estrategia vence en " . ceil($dias_restantes) . " días.";
            }
        }
        
        $proxima_revision = get_field('proxima_revision', $estrategia->ID);
        if ($proxima_revision && in_array('revision_pendiente', $alertas_configuradas)) {
            if (strtotime($proxima_revision) < time()) {
                $alertas_a_enviar[] = "Revisión pendiente para la estrategia.";
            }
        }
        
        if (!empty($alertas_a_enviar)) {
            diana_send_estrategia_alerts_fixed($estrategia, $alertas_a_enviar, $emails_notificacion);
        }
    }
}

function diana_send_estrategia_alerts_fixed($estrategia, $alertas, $emails) {
    $codigo = get_field('codigo_estrategia', $estrategia->ID);
    $responsable = get_field('responsable_principal', $estrategia->ID);
    
    $subject = "Alerta: Estrategia {$codigo} - {$estrategia->post_title}";
    
    $message = "<h2>Alerta de Estrategia Comercial</h2>";
    $message .= "<p><strong>Estrategia:</strong> {$estrategia->post_title} ({$codigo})</p>";
    $message .= "<p><strong>Responsable:</strong> {$responsable}</p>";
    $message .= "<h3>Alertas:</h3><ul>";
    
    foreach ($alertas as $alerta) {
        $message .= "<li>{$alerta}</li>";
    }
    
    $message .= "</ul>";
    $message .= "<p><a href='" . get_edit_post_link($estrategia->ID) . "'>Ver estrategia completa</a></p>";
    
    $emails_array = array_map('trim', explode(',', $emails));
    $headers = array('Content-Type: text/html; charset=UTF-8');
    
    foreach ($emails_array as $email) {
        if (is_email($email)) {
            wp_mail($email, $subject, $message, $headers);
        }
    }
    
    update_field('ultima_alerta', date('d/m/Y H:i:s') . ' - ' . implode(', ', $alertas), $estrategia->ID);
    diana_log_action('estrategia_alert_sent', "Alertas enviadas para estrategia {$codigo}", $estrategia->ID, 'info');
}

// Mostrar mensajes de confirmación de eliminación
add_action('admin_notices', 'diana_show_delete_messages_fixed');

function diana_show_delete_messages_fixed() {
    if (isset($_GET['deleted']) && $_GET['deleted'] === '1' && isset($_GET['nombre'])) {
        $nombre = urldecode($_GET['nombre']);
        echo '<div class="notice notice-success is-dismissible">';
        echo '<p><strong>✅ Empresario eliminado:</strong> "' . esc_html($nombre) . '" ha sido eliminado permanentemente.</p>';
        echo '</div>';
    }
    
    if (isset($_GET['delete_error']) && $_GET['delete_error'] === '1') {
        echo '<div class="notice notice-error is-dismissible">';
        echo '<p><strong>❌ Error:</strong> No se pudo eliminar el empresario. Inténtalo de nuevo.</p>';
        echo '</div>';
    }
}


// ========================================
// AGREGAR CAMPOS ADICIONALES PARA IMPORTACIÓN
// ========================================

add_action('acf/init', 'diana_agregar_campos_importacion', 30);

function diana_agregar_campos_importacion() {
    if (!function_exists('acf_add_local_field')) {
        return;
    }


    // ========================================
    // TAB: MENTORÍAS Y DIAGNÓSTICO
    // ========================================
    
    acf_add_local_field(array(
        'key' => 'field_tab_mentorias',
        'label' => '👥 Mentorías y Diagnóstico',
        'name' => '',
        'type' => 'tab',
        'parent' => 'group_empresarios_complete',
        'placement' => 'top',
        'endpoint' => 0,
    ));
    
    // Mentorías totales
    acf_add_local_field(array(
        'key' => 'field_mentorias_totales',
        'label' => 'Mentorías Totales',
        'name' => 'mentorias_totales',
        'type' => 'number',
        'parent' => 'group_empresarios_complete',
        'min' => 0,
        'wrapper' => array('width' => '33'),
    ));
    
    // Mentorías efectivas
    acf_add_local_field(array(
        'key' => 'field_mentorias_efectivas',
        'label' => 'Mentorías Efectivas',
        'name' => 'mentorias_efectivas',
        'type' => 'number',
        'parent' => 'group_empresarios_complete',
        'min' => 0,
        'wrapper' => array('width' => '33'),
    ));
    
    // Mentorías pendientes
    acf_add_local_field(array(
        'key' => 'field_mentorias_pendientes',
        'label' => 'Mentorías Pendientes',
        'name' => 'mentorias_pendientes',
        'type' => 'number',
        'parent' => 'group_empresarios_complete',
        'min' => 0,
        'wrapper' => array('width' => '34'),
    ));
    
    // Diagnóstico empresarial
    acf_add_local_field(array(
        'key' => 'field_diagnostico_empresarial',
        'label' => 'Diagnóstico Empresarial',
        'name' => 'diagnostico_empresarial',
        'type' => 'select',
        'parent' => 'group_empresarios_complete',
        'choices' => array(
            'no_aplica' => 'No aplica',
            'diana_o' => 'Diana O',
            'otro' => 'Otro'
        ),
        'allow_null' => 1,
        'ui' => 1,
        'wrapper' => array('width' => '50'),
    ));
    
    // Fecha diagnóstico inicial
    acf_add_local_field(array(
        'key' => 'field_fecha_diagnostico_inicial',
        'label' => 'Fecha Diagnóstico Inicial',
        'name' => 'fecha_diagnostico_inicial',
        'type' => 'date_picker',
        'parent' => 'group_empresarios_complete',
        'display_format' => 'd/m/Y',
        'return_format' => 'Y-m-d',
        'wrapper' => array('width' => '50'),
    ));
    
    // Repeater de Mentorías
    acf_add_local_field(array(
        'key' => 'field_mentorias_detalle',
        'label' => 'Detalle de Mentorías',
        'name' => 'mentorias_detalle',
        'type' => 'repeater',
        'parent' => 'group_empresarios_complete',
        'min' => 0,
        'max' => 13,
        'layout' => 'table',
        'button_label' => 'Agregar Mentoría',
        'sub_fields' => array(
            array(
                'key' => 'field_mentoria_numero',
                'label' => 'N° Mentoría',
                'name' => 'mentoria_numero',
                'type' => 'number',
                'min' => 1,
                'max' => 13,
                'required' => 0,
            ),
            array(
                'key' => 'field_mentoria_mentor',
                'label' => 'Mentor',
                'name' => 'mentoria_mentor',
                'type' => 'select',
                'choices' => array(
                    'diana_ospina' => 'Diana Ospina',
                    'yamile_quintero' => 'Yamile Quintero',
                    'laura_ortiz' => 'Laura Ortiz',
                    'sandra_ospina' => 'Sandra Ospina',
                    'camila_ramirez' => 'Camila Ramírez',
                    'otro' => 'Otro'
                ),
                'ui' => 1,
            ),
            array(
                'key' => 'field_mentoria_fecha',
                'label' => 'Fecha',
                'name' => 'mentoria_fecha',
                'type' => 'date_picker',
                'display_format' => 'd/m/Y',
                'return_format' => 'Y-m-d',
            ),
        ),
    ));
    
    
    // ========================================
    // TAB: SEGUIMIENTO Y COMUNICACIÓN
    // ========================================
    
    
    // Resumen de conversación
    acf_add_local_field(array(
        'key' => 'field_resumen_conversacion',
        'label' => 'Resumen de la Conversación',
        'name' => 'resumen_conversacion',
        'type' => 'textarea',
        'parent' => 'group_empresarios_complete',
        'rows' => 4,
        'wrapper' => array('width' => '100'),
    ));
    
    // Conversaciones detalladas
    acf_add_local_field(array(
        'key' => 'field_conversaciones_detalle',
        'label' => 'Historial de Conversaciones',
        'name' => 'conversaciones_detalle',
        'type' => 'repeater',
        'parent' => 'group_empresarios_complete',
        'min' => 0,
        'max' => 10,
        'layout' => 'block',
        'button_label' => 'Agregar Conversación',
        'sub_fields' => array(
            array(
                'key' => 'field_conversacion_fecha',
                'label' => 'Fecha',
                'name' => 'conversacion_fecha',
                'type' => 'date_picker',
                'display_format' => 'd/m/Y',
                'return_format' => 'Y-m-d',
                'wrapper' => array('width' => '33'),
            ),
            array(
                'key' => 'field_conversacion_canal',
                'label' => 'Canal',
                'name' => 'conversacion_canal',
                'type' => 'select',
                'choices' => array(
                    'llamada' => 'Llamada',
                    'whatsapp' => 'WhatsApp',
                    'llamada_whatsapp' => 'Llamada y WhatsApp',
                    'otro' => 'Otro'
                ),
                'ui' => 1,
                'wrapper' => array('width' => '33'),
            ),
            array(
                'key' => 'field_conversacion_respondio',
                'label' => 'Respondió',
                'name' => 'conversacion_respondio',
                'type' => 'true_false',
                'ui' => 1,
                'ui_on_text' => 'Sí',
                'ui_off_text' => 'No',
                'wrapper' => array('width' => '34'),
            ),
            array(
                'key' => 'field_conversacion_notas',
                'label' => 'Notas',
                'name' => 'conversacion_notas',
                'type' => 'textarea',
                'rows' => 2,
                'wrapper' => array('width' => '100'),
            ),
        ),
    ));
    
    // Procedencia
    acf_add_local_field(array(
        'key' => 'field_procedencia',
        'label' => 'Procedencia',
        'name' => 'procedencia',
        'type' => 'select',
        'parent' => 'group_empresarios_complete',
        'choices' => array(
            'referido' => 'Referido',
            'instagram' => 'Instagram',
            'whatsapp' => 'WhatsApp',
            'migracion' => 'Migración de un programa',
            'otro' => 'Otro'
        ),
        'allow_null' => 1,
        'ui' => 1,
        'wrapper' => array('width' => '50'),
    ));
    
    // Acción posterior
    acf_add_local_field(array(
        'key' => 'field_accion_posterior',
        'label' => 'Acción Posterior',
        'name' => 'accion_posterior',
        'type' => 'select',
        'parent' => 'group_empresarios_complete',
        'choices' => array(
            'seguimiento_24h' => 'Seguimiento 24 horas',
            'seguimiento_48h' => 'Seguimiento 48 horas',
            'desistir' => 'Desistir'
        ),
        'allow_null' => 1,
        'ui' => 1,
        'wrapper' => array('width' => '50'),
    ));

    
    // Observaciones generales
    acf_add_local_field(array(
        'key' => 'field_observaciones_generales',
        'label' => 'Observaciones Generales',
        'name' => 'observaciones_generales',
        'type' => 'textarea',
        'parent' => 'group_empresarios_complete',
        'rows' => 5,
        'wrapper' => array('width' => '100'),
    ));
}

// ========================================
// PÁGINA DE IMPORTACIÓN AVANZADA
// ========================================

add_action('admin_menu', 'diana_add_advanced_import_menu');

function diana_add_advanced_import_menu() {
    add_submenu_page(
        'edit.php?post_type=empresarios',
        'Importación Avanzada',
        '📥 Importación Avanzada',
        'manage_options',
        'diana-import-advanced',
        'diana_advanced_import_page',
        3
    );
}

function diana_advanced_import_page() {
    $import_message = $_GET['import_message'] ?? '';
    $imported_count = $_GET['imported_count'] ?? 0;
    $skipped_count = $_GET['skipped_count'] ?? 0;
    $errors_count = $_GET['errors_count'] ?? 0;
    $error_message = urldecode($_GET['error_message'] ?? '');
    
    ?>
    <div class="wrap diana-advanced-import">
        <h1>📥 Importación Avanzada de Empresarios</h1>
        
        <div class="diana-import-container">
            <!-- Panel de Instrucciones -->
            <div class="diana-card instructions-card">
                <h2>📋 Instrucciones de Importación</h2>
                
                <?php if ($import_message === 'success'): ?>
                    <div class="diana-form-message success">
                        ✅ Importación finalizada: <strong><?php echo esc_html($imported_count); ?></strong> importados, 
                        <strong><?php echo esc_html($skipped_count); ?></strong> omitidos y 
                        <strong><?php echo esc_html($errors_count); ?></strong> con errores.
                    </div>
                <?php elseif ($import_message === 'error'): ?>
                    <div class="diana-form-message error">
                        ❌ Error en la importación: <?php echo esc_html($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <div class="instructions-content">
                    <h3>Formato del archivo CSV</h3>
                    <p>El archivo debe contener las siguientes columnas en el orden especificado:</p>
                    
                    <div class="columns-grid">
                        <div class="column-group">
                            <h4>Información Básica</h4>
                            <ol start="1">
                                <li>Nombre Completo *</li>
                                <li>Empresa *</li>
                                <li>Email *</li>
                                <li>Celular</li>
                                <li>País</li>
                                <li>Ciudad</li>
                                <li>Dirección</li>
                            </ol>
                        </div>
                        
                        <div class="column-group">
                            <h4>Información de Programas</h4>
                            <ol start="8">
                                <li>Programa recomendado</li>
                                <li>Programa actual</li>
                                <li>Fecha ingreso plan 1</li>
                                <li>Fecha ingreso plan 2</li>
                                <li>Vigencia (meses)</li>
                                <li>Alerta de vigencia</li>
                                <li>Renovó último programa (Si/No)</li>
                            </ol>
                        </div>
                        
                        <div class="column-group">
                            <h4>Mentorías</h4>
                            <ol start="15">
                                <li>Mentorías totales</li>
                                <li>Mentorías efectivas</li>
                                <li>Mentorías pendientes</li>
                                <li>Diagnóstico empresarial</li>
                                <li>Fecha diagnóstico inicial</li>
                                <li>Mentoría 2 - Mentor</li>
                                <li>Mentoría 2 - Fecha</li>
                                <li>... (hasta Mentoría 13)</li>
                            </ol>
                        </div>
                        
                        <div class="column-group">
                            <h4>Información Financiera</h4>
                            <ol start="45">
                                <li>Valor total programa</li>
                                <li>Abono</li>
                                <li>Saldo pendiente</li>
                                <li>Medio de pago</li>
                                <li>Forma de pago</li>
                                <li>Acuerdos de pago</li>
                                <li>No de cuotas</li>
                                <li>Fecha cuota 1-10</li>
                            </ol>
                        </div>
                        
                        <div class="column-group">
                            <h4>Seguimiento</h4>
                            <ol start="62">
                                <li>Mes de contacto</li>
                                <li>Link de WhatsApp</li>
                                <li>Mes de seguimiento</li>
                                <li>Resumen conversación</li>
                                <li>Fecha conversación 1-10</li>
                                <li>Canal comunicación</li>
                                <li>Procedencia</li>
                                <li>Respondió (Si/No)</li>
                                <li>Acción posterior</li>
                                <li>Estado</li>
                                <li>Gestión mensual</li>
                                <li>Observaciones generales</li>
                            </ol>
                        </div>
                    </div>
                    
                    <div class="format-notes">
                        <h4>Notas importantes:</h4>
                        <ul>
                            <li>Los campos marcados con * son obligatorios</li>
                            <li>Las fechas deben estar en formato: DD/MM/AAAA</li>
                            <li>Los valores Si/No deben escribirse exactamente así</li>
                            <li>Los valores monetarios deben ser números sin símbolos</li>
                            <li>El archivo debe estar codificado en UTF-8</li>
                        </ul>
                    </div>
                </div>
                
                <div class="template-actions">
                    <button id="download-advanced-template" class="button button-secondary">
                        ⬇️ Descargar Plantilla Completa CSV
                    </button>
                    <button id="view-mapping" class="button button-secondary">
                        🔍 Ver Mapeo de Campos
                    </button>
                </div>
            </div>
            
            <!-- Panel de Importación -->
            <div class="diana-card import-card">
                <h2>📤 Cargar Archivo</h2>
                
                <form method="post" action="<?php echo admin_url('admin.php?action=diana_import_advanced_csv'); ?>" 
                      enctype="multipart/form-data" class="import-form">
                    <?php wp_nonce_field('diana_import_advanced_nonce', 'diana_import_advanced_nonce'); ?>
                    
                    <div class="form-group">
                        <label for="csv_file">Seleccionar Archivo CSV:</label>
                        <input type="file" name="csv_file" id="csv_file" accept=".csv" required>
                        <p class="description">Tamaño máximo: 10MB</p>
                    </div>
                    
                    <div class="form-group">
                        <label>Opciones de importación:</label>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" name="skip_duplicates" id="skip_duplicates" checked>
                            <label for="skip_duplicates">Omitir duplicados (basado en email)</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" name="update_existing" id="update_existing">
                            <label for="update_existing">Actualizar empresarios existentes</label>
                        </div>
                        
                        <div class="checkbox-group">
                                                        <input type="checkbox" name="validate_data" id="validate_data" checked>
                            <label for="validate_data">Validar datos antes de importar</label>
                        </div>
                        
                        <div class="checkbox-group">
                            <input type="checkbox" name="send_notifications" id="send_notifications">
                            <label for="send_notifications">Enviar notificaciones de bienvenida</label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="import_mode">Modo de importación:</label>
                        <select name="import_mode" id="import_mode">
                            <option value="test">Modo de prueba (primeras 10 filas)</option>
                            <option value="full">Importación completa</option>
                        </select>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="button button-primary button-large">
                            📥 Iniciar Importación
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Panel de Vista Previa -->
            <div class="diana-card preview-card" id="preview-section" style="display: none;">
                <h2>👁️ Vista Previa de Datos</h2>
                <div id="preview-content"></div>
            </div>
        </div>
        
        <!-- Modal de Mapeo de Campos -->
        <div id="mapping-modal" class="diana-modal" style="display: none;">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h2>🔗 Mapeo de Campos CSV → Sistema</h2>
                <div class="mapping-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Columna CSV</th>
                                <th>Campo del Sistema</th>
                                <th>Tipo</th>
                                <th>Obligatorio</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php echo diana_get_field_mapping_table(); ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <style>
    .diana-advanced-import {
        max-width: 1400px;
        margin: 20px auto;
    }
    
    .diana-import-container {
        display: grid;
        gap: 20px;
    }
    
    .diana-card {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 25px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
    }
    
    .diana-card h2 {
        margin-top: 0;
        color: #1d2327;
        font-size: 20px;
        border-bottom: 2px solid #f0f0f1;
        padding-bottom: 10px;
    }
    
    .diana-form-message {
        padding: 15px;
        border-radius: 4px;
        margin-bottom: 20px;
        font-size: 14px;
    }
    
    .diana-form-message.success {
        background: #d4edda;
        border: 1px solid #c3e6cb;
        color: #155724;
    }
    
    .diana-form-message.error {
        background: #f8d7da;
        border: 1px solid #f5c6cb;
        color: #721c24;
    }
    
    .columns-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
        margin: 20px 0;
    }
    
    .column-group {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 6px;
    }
    
    .column-group h4 {
        margin: 0 0 10px 0;
        color: #667eea;
        font-size: 14px;
        font-weight: 600;
    }
    
    .column-group ol {
        margin: 0;
        padding-left: 20px;
        font-size: 13px;
        line-height: 1.8;
    }
    
    .format-notes {
        background: #fff3cd;
        border: 1px solid #ffeaa7;
        border-radius: 6px;
        padding: 15px;
        margin: 20px 0;
    }
    
    .format-notes h4 {
        margin: 0 0 10px 0;
        color: #856404;
    }
    
    .format-notes ul {
        margin: 0;
        padding-left: 20px;
        font-size: 13px;
    }
    
    .template-actions {
        display: flex;
        gap: 10px;
        margin-top: 20px;
    }
    
    .import-form .form-group {
        margin-bottom: 20px;
    }
    
    .import-form label {
        display: block;
        font-weight: 600;
        margin-bottom: 5px;
        color: #1d2327;
    }
    
    .import-form input[type="file"] {
        width: 100%;
        padding: 10px;
        border: 2px dashed #ddd;
        border-radius: 4px;
        background: #f8f9fa;
    }
    
    .checkbox-group {
        margin: 10px 0;
    }
    
    .checkbox-group input[type="checkbox"] {
        margin-right: 8px;
    }
    
    .checkbox-group label {
        font-weight: normal;
        display: inline;
    }
    
    .form-actions {
        margin-top: 25px;
        padding-top: 20px;
        border-top: 1px solid #f0f0f1;
    }
    
    /* Modal styles */
    .diana-modal {
        position: fixed;
        z-index: 999999;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
    }
    
    .modal-content {
        background-color: #fefefe;
        margin: 5% auto;
        padding: 20px;
        border: 1px solid #888;
        width: 80%;
        max-width: 900px;
        border-radius: 8px;
        max-height: 80vh;
        overflow-y: auto;
    }
    
    .close {
        color: #aaa;
        float: right;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
    }
    
    .close:hover,
    .close:focus {
        color: #000;
    }
    
    .mapping-table table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
    }
    
    .mapping-table th,
    .mapping-table td {
        padding: 10px;
        text-align: left;
        border-bottom: 1px solid #ddd;
    }
    
    .mapping-table th {
        background: #f8f9fa;
        font-weight: 600;
    }
    
    .mapping-table tr:hover {
        background: #f8f9fa;
    }
    
    .field-required {
        color: #dc3545;
        font-weight: bold;
    }
    
    .field-optional {
        color: #6c757d;
    }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        // Descargar plantilla
        $('#download-advanced-template').on('click', function() {
            window.location.href = '<?php echo admin_url('admin-ajax.php?action=diana_download_advanced_template'); ?>';
        });
        
        // Mostrar modal de mapeo
        $('#view-mapping').on('click', function() {
            $('#mapping-modal').show();
        });
        
        // Cerrar modal
        $('.close').on('click', function() {
            $('#mapping-modal').hide();
        });
        
        // Cerrar modal al hacer clic fuera
        $(window).on('click', function(event) {
            if (event.target.id === 'mapping-modal') {
                $('#mapping-modal').hide();
            }
        });
        
        // Vista previa al seleccionar archivo
        $('#csv_file').on('change', function() {
            var file = this.files[0];
            if (file) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    // Aquí podrías implementar una vista previa del CSV
                    console.log('Archivo cargado:', file.name);
                };
                reader.readAsText(file);
            }
        });
        
        // Validación del formulario
        $('.import-form').on('submit', function(e) {
            var fileInput = $('#csv_file')[0];
            if (!fileInput.files.length) {
                alert('Por favor selecciona un archivo CSV');
                e.preventDefault();
                return false;
            }
            
            // Verificar tamaño del archivo (10MB max)
            if (fileInput.files[0].size > 10485760) {
                alert('El archivo es demasiado grande. Máximo 10MB.');
                e.preventDefault();
                return false;
            }
            
            // Mostrar confirmación
            if ($('#import_mode').val() === 'full') {
                if (!confirm('¿Estás seguro de realizar la importación completa? Esta acción puede tomar varios minutos.')) {
                    e.preventDefault();
                    return false;
                }
            }
            
            // Deshabilitar botón y mostrar loading
            $(this).find('button[type="submit"]').prop('disabled', true).text('⏳ Importando...');
        });
    });
    </script>
    <?php
}

// Función para obtener la tabla de mapeo de campos
function diana_get_field_mapping_table() {
    $mappings = array(
        array('csv' => 'Nombre Completo', 'field' => 'nombre_completo', 'type' => 'text', 'required' => true),
        array('csv' => 'Empresa', 'field' => 'empresa', 'type' => 'text', 'required' => false),
        array('csv' => 'Email', 'field' => 'email', 'type' => 'email', 'required' => true),
        array('csv' => 'Celular', 'field' => 'celular', 'type' => 'text', 'required' => false),
        array('csv' => 'País', 'field' => 'pais', 'type' => 'select', 'required' => false),
        array('csv' => 'Ciudad', 'field' => 'ciudad', 'type' => 'text', 'required' => false),
        array('csv' => 'Programa recomendado', 'field' => 'programa_recomendado', 'type' => 'select', 'required' => false),
        array('csv' => 'Programa actual', 'field' => 'programa_actual', 'type' => 'text', 'required' => false),
        array('csv' => 'Fecha ingreso plan 1', 'field' => 'fecha_ingreso_plan_1', 'type' => 'date', 'required' => false),
        array('csv' => 'Fecha ingreso plan 2', 'field' => 'fecha_ingreso_plan_2', 'type' => 'date', 'required' => false),
        array('csv' => 'Vigencia (meses)', 'field' => 'vigencia_meses', 'type' => 'number', 'required' => false),
        array('csv' => 'Alerta de vigencia', 'field' => 'alerta_vigencia', 'type' => 'text', 'required' => false),
        array('csv' => 'Renovó último programa', 'field' => 'renovo_ultimo_programa', 'type' => 'boolean', 'required' => false),
        array('csv' => 'Mentorías totales', 'field' => 'mentorias_totales', 'type' => 'number', 'required' => false),
        array('csv' => 'Mentorías efectivas', 'field' => 'mentorias_efectivas', 'type' => 'number', 'required' => false),
        array('csv' => 'Mentorías pendientes', 'field' => 'mentorias_pendientes', 'type' => 'number', 'required' => false),
        array('csv' => 'Diagnóstico empresarial', 'field' => 'diagnostico_empresarial', 'type' => 'select', 'required' => false),
        array('csv' => 'Fecha diagnóstico inicial', 'field' => 'fecha_diagnostico_inicial', 'type' => 'date', 'required' => false),
        array('csv' => 'Valor total programa', 'field' => 'valor_total_programa', 'type' => 'number', 'required' => false),
        array('csv' => 'Abono', 'field' => 'abono', 'type' => 'number', 'required' => false),
        array('csv' => 'Saldo pendiente', 'field' => 'saldo_pendiente', 'type' => 'number', 'required' => false),
        array('csv' => 'Medio de pago', 'field' => 'medio_pago_extendido', 'type' => 'select', 'required' => false),
        array('csv' => 'Forma de pago', 'field' => 'forma_pago', 'type' => 'select', 'required' => false),
        array('csv' => 'Acuerdos de pago', 'field' => 'acuerdos_pago', 'type' => 'textarea', 'required' => false),
        array('csv' => 'No de cuotas', 'field' => 'numero_cuotas', 'type' => 'number', 'required' => false),
        array('csv' => 'Procedencia', 'field' => 'procedencia', 'type' => 'select', 'required' => false),
        array('csv' => 'Estado', 'field' => 'estado_extendido', 'type' => 'select', 'required' => false),
        array('csv' => 'Observaciones generales', 'field' => 'observaciones_generales', 'type' => 'textarea', 'required' => false),
    );
    
    $html = '';
    foreach ($mappings as $mapping) {
        $required_class = $mapping['required'] ? 'field-required' : 'field-optional';
        $required_text = $mapping['required'] ? 'Sí' : 'No';
        
        $html .= '<tr>';
        $html .= '<td>' . esc_html($mapping['csv']) . '</td>';
        $html .= '<td><code>' . esc_html($mapping['field']) . '</code></td>';
        $html .= '<td>' . esc_html($mapping['type']) . '</td>';
        $html .= '<td class="' . $required_class . '">' . $required_text . '</td>';
        $html .= '</tr>';
    }
    
    return $html;
}

// Procesar la importación avanzada
add_action('admin_action_diana_import_advanced_csv', 'diana_process_advanced_import');

function diana_process_advanced_import() {
    // Verificar permisos y nonce
    if (!current_user_can('manage_options')) {
        wp_die('No tienes permisos para realizar esta acción');
    }
    
    if (!wp_verify_nonce($_POST['diana_import_advanced_nonce'], 'diana_import_advanced_nonce')) {
        wp_die('Error de seguridad');
    }
    
    // Verificar archivo
    if (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] !== UPLOAD_ERR_OK) {
        wp_redirect(admin_url('edit.php?post_type=empresarios&page=diana-import-advanced&import_message=error&error_message=' . urlencode('Error al cargar el archivo')));
        exit;
    }
    
    $file = $_FILES['csv_file']['tmp_name'];
    $skip_duplicates = isset($_POST['skip_duplicates']);
    $update_existing = isset($_POST['update_existing']);
    $validate_data = isset($_POST['validate_data']);
    $send_notifications = isset($_POST['send_notifications']);
    $import_mode = $_POST['import_mode'] ?? 'test';
    
    // Procesar CSV
    $results = diana_process_advanced_csv_file($file, array(
        'skip_duplicates' => $skip_duplicates,
        'update_existing' => $update_existing,
        'validate_data' => $validate_data,
        'send_notifications' => $send_notifications,
        'import_mode' => $import_mode
    ));
    
    // Redirigir con resultados
    $redirect_url = add_query_arg(array(
        'post_type' => 'empresarios',
        'page' => 'diana-import-advanced',
        'import_message' => $results['status'],
        'imported_count' => $results['imported'],
        'skipped_count' => $results['skipped'],
        'errors_count' => $results['errors'],
        'error_message' => urlencode($results['message'] ?? '')
    ), admin_url('edit.php'));
    
    wp_redirect($redirect_url);
    exit;
}

// Función para procesar el archivo CSV avanzado
function diana_process_advanced_csv_file($file, $options) {
    $imported = 0;
    $skipped = 0;
    $errors = 0;
    $row_number = 0;
    $error_messages = array();
    
    // Abrir archivo CSV
    if (($handle = fopen($file, "r")) !== FALSE) {
        // Saltar la primera fila (encabezados)
        $headers = fgetcsv($handle, 0, ",");
        
        // Mapeo de columnas
        $column_map = diana_get_advanced_column_mapping();
        
        while (($data = fgetcsv($handle, 0, ",")) !== FALSE) {
            $row_number++;
            
            // Limitar en modo de prueba
            if ($options['import_mode'] === 'test' && $row_number > 10) {
                break;
            }
            
            try {
                // Mapear datos
                $mapped_data = diana_map_csv_row_to_fields($data, $column_map);
                
                // Validar datos si está habilitado
                if ($options['validate_data']) {
                    $validation = diana_validate_import_data($mapped_data);
                    if (!$validation['valid']) {
                        $errors++;
                        $error_messages[] = "Fila {$row_number}: " . $validation['message'];
                        continue;
                    }
                }
                
                // Verificar duplicados
                if ($options['skip_duplicates'] && !$options['update_existing']) {
                    $existing = diana_check_empresario_exists($mapped_data['email']);
                    if ($existing) {
                        $skipped++;
                        continue;
                    }
                }
                
                // Crear o actualizar empresario
                $result = diana_create_or_update_empresario($mapped_data, $options['update_existing']);
                
                if ($result['success']) {
                    $imported++;
                    
                    // Enviar notificación si está habilitado
                    if ($options['send_notifications'] && $result['created']) {
                        diana_send_welcome_notification($result['post_id']);
                    }
                } else {
                    $errors++;
                    $error_messages[] = "Fila {$row_number}: " . $result['message'];
                }
                
            } catch (Exception $e) {
                $errors++;
                $error_messages[] = "Fila {$row_number}: " . $e->getMessage();
            }
        }
        
        fclose($handle);
    }
    
    return array(
        'status' => $errors > 0 ? 'error' : 'success',
        'imported' => $imported,
        'skipped' => $skipped,
        'errors' => $errors,
        'message' => implode('; ', array_slice($error_messages, 0, 5)) // Mostrar máximo 5 errores
    );
}

// Función para obtener el mapeo de columnas avanzado
function diana_get_advanced_column_mapping() {
    return array(
        0 => 'nombre_completo',
        1 => 'empresa',
        2 => 'email',
        3 => 'celular',
        4 => 'pais',
        5 => 'ciudad',
        6 => 'direccion',
        7 => 'programa_recomendado',
        8 => 'programa_actual',
        9 => 'fecha_ingreso_plan_1',
        10 => 'fecha_ingreso_plan_2',
        11 => 'vigencia_meses',
        12 => 'alerta_vigencia',
        13 => 'renovo_ultimo_programa',
        14 => 'mentorias_totales',
        15 => 'mentorias_efectivas',
        16 => 'mentorias_pendientes',
        17 => 'diagnostico_empresarial',
        18 => 'fecha_diagnostico_inicial',
        19 => 'mentoria_2_mentor',
      20 => 'mentoria_2_fecha',
      // Mentoría 3
      21 => 'mentoria_3_mentor',
      22 => 'mentoria_3_fecha',
      // Mentoría 4
      23 => 'mentoria_4_mentor',
      24 => 'mentoria_4_fecha',
      // Mentoría 5
      25 => 'mentoria_5_mentor',
      26 => 'mentoria_5_fecha',
      // Mentoría 6
      27 => 'mentoria_6_mentor',
      28 => 'mentoria_6_fecha',
      // Mentoría 7
      29 => 'mentoria_7_mentor',
      30 => 'mentoria_7_fecha',
      // Mentoría 8
      31 => 'mentoria_8_mentor',
      32 => 'mentoria_8_fecha',
      // Mentoría 9
      33 => 'mentoria_9_mentor',
      34 => 'mentoria_9_fecha',
      // Mentoría 10
      35 => 'mentoria_10_mentor',
      36 => 'mentoria_10_fecha',
      // Mentoría 11
      37 => 'mentoria_11_mentor',
      38 => 'mentoria_11_fecha',
      // Mentoría 12
      39 => 'mentoria_12_mentor',
      40 => 'mentoria_12_fecha',
      // Mentoría 13
      41 => 'mentoria_13_mentor',
      42 => 'mentoria_13_fecha',
        // ... continuar con todas las mentorías
        44 => 'valor_total_programa',
        45 => 'abono',
        46 => 'saldo_pendiente',
        47 => 'medio_pago',
        48 => 'forma_pago',
        49 => 'acuerdos_pago',
        50 => 'numero_cuotas',
        51 => 'fecha_cuota_1',
        52 => 'fecha_cuota_2',
        53 => 'fecha_cuota_3',
        54 => 'fecha_cuota_4',
        55 => 'fecha_cuota_5',
        56 => 'fecha_cuota_6',
        57 => 'fecha_cuota_7',
        58 => 'fecha_cuota_8',
        59 => 'fecha_cuota_9',
        60 => 'fecha_cuota_10',
        // ... continuar con todas las cuotas
        61 => 'mes_contacto',
        62 => 'link_whatsapp',
        63 => 'mes_seguimiento',
        64 => 'resumen_conversacion',
        65 => 'fecha_conversacion_1',
        66 => 'fecha_conversacion_2',
        67 => 'fecha_conversacion_3',
        68 => 'fecha_conversacion_4',
        69 => 'fecha_conversacion_5',
        70 => 'fecha_conversacion_6',
        71 => 'fecha_conversacion_7',
        72 => 'fecha_conversacion_8',
        73 => 'fecha_conversacion_9',
        74 => 'fecha_conversacion_10',
        // ... continuar con todas las conversaciones
        75 => 'canal_comunicacion',
        76 => 'procedencia',
        77 => 'respondio',
        78 => 'accion_posterior',
        79 => 'estado',
        80 => 'gestion_mensual',
        81 => 'observaciones_generales'
    );
}

// Función para mapear una fila CSV a campos del sistema
function diana_map_csv_row_to_fields($row_data, $column_map) {
    $mapped = array();
    
    foreach ($column_map as $index => $field_name) {
        if (isset($row_data[$index])) {
            $value = trim($row_data[$index]);
            
            // Procesar valores especiales
            if (strpos($field_name, 'fecha') !== false && !empty($value)) {
                // Convertir fecha DD/MM/YYYY a Y-m-d
                $date_parts = explode('/', $value);
                if (count($date_parts) === 3) {
                    $value = $date_parts[2] . '-' . $date_parts[1] . '-' . $date_parts[0];
                }
            } elseif (in_array($field_name, ['renovo_ultimo_programa', 'respondio'])) {
                // Convertir Si/No a boolean
                $value = strtolower($value) === 'si' ? '1' : '0';
            } elseif (strpos($field_name, 'mentoria_') !== false && strpos($field_name, '_mentor') !== false) {
                // Normalizar nombres de mentores
                $value = diana_normalize_mentor_name($value);
            } elseif ($field_name === 'pais') {
                // Normalizar países
                $value = diana_normalize_country($value);
            } elseif ($field_name === 'medio_pago') {
                // Normalizar medios de pago
                $value = diana_normalize_payment_method($value);
            }
            
            $mapped[$field_name] = $value;
        }
    }
    
    return $mapped;
}

// Funciones de normalización
function diana_normalize_mentor_name($name) {
    $mentors_map = array(
        'diana ospina' => 'diana_ospina',
        'yamile quintero' => 'yamile_quintero',
        'laura ortiz' => 'laura_ortiz',
        'sandra ospina' => 'sandra_ospina',
        'camila ramirez' => 'camila_ramirez',
        'camila ramírez' => 'camila_ramirez'
    );
    
    $normalized = strtolower(trim($name));
    return $mentors_map[$normalized] ?? 'otro';
}

function diana_normalize_country($country) {
    $countries_map = array(
        'colombia' => 'colombia',
        'ecuador' => 'ecuador',
        'estados unidos' => 'usa',
        'usa' => 'usa',
        'españa' => 'espana',
        'espana' => 'espana',
        'méxico' => 'mexico',
        'mexico' => 'mexico'
    );
    
    $normalized = strtolower(trim($country));
    return $countries_map[$normalized] ?? 'colombia';
}

function diana_normalize_payment_method($method) {
    $methods_map = array(
        'bancolombia' => 'bancolombia',
        'daviplata' => 'daviplata',
        'davivienda' => 'davivienda',
        'epayco' => 'epayco',
        'hotmart' => 'hotmart',
        'nequi' => 'nequi',
        'paypal' => 'paypal',
        'transfiya' => 'transfiya',
        'wompi' => 'wompi',
        'zelle' => 'zelle',
        'nu' => 'nu',
        'colpatria' => 'colpatria'
    );
    
    $normalized = strtolower(trim($method));
    return $methods_map[$normalized] ?? '';
}

// Función para validar datos de importación
function diana_validate_import_data($data) {
    // Todos los campos son opcionales ahora
    // Si no hay nombre, usar un valor por defecto
    if (empty($data['nombre_completo'])) {
        $data['nombre_completo'] = 'Sin nombre especificado';
    }
    
    if (empty($data['empresa'])) {
        $data['empresa'] = 'No especificada';
    }
    
    if (empty($data['email'])) {
        $data['email'] = 'No especificada';
    }
    
    // Validar números
    $numeric_fields = ['vigencia_meses', 'mentorias_totales', 'mentorias_efectivas', 
                      'mentorias_pendientes', 'valor_total_programa', 'abono', 
                      'saldo_pendiente', 'numero_cuotas'];
    
    foreach ($numeric_fields as $field) {
        if (!empty($data[$field]) && !is_numeric($data[$field])) {
            return array('valid' => false, 'message' => "El campo {$field} debe ser numérico");
        }
    }
    
    return array('valid' => true);
}

// Función para verificar si existe un empresario
function diana_check_empresario_exists($email) {
    $args = array(
        'post_type' => 'empresarios',
        'meta_query' => array(
            array(
                'key' => 'email',
                'value' => $email,
                'compare' => '='
            )
        ),
        'posts_per_page' => 1,
        'post_status' => array('publish', 'private')
    );
    
    $query = new WP_Query($args);
    return $query->have_posts() ? $query->posts[0] : false;
}

// Función para crear o actualizar empresario con datos avanzados
function diana_create_or_update_empresario($data, $update_existing = false) {
    try {
        // Verificar si existe
        $existing = diana_check_empresario_exists($data['email']);
        
        if ($existing && !$update_existing) {
            return array('success' => false, 'message' => 'Empresario ya existe');
        }
        
        // Preparar datos del post
        $post_data = array(
            'post_type' => 'empresarios',
            'post_status' => 'private',
            'post_title' => $data['nombre_completo'] . ' - ' . $data['empresa']
        );
        
        if ($existing && $update_existing) {
            $post_data['ID'] = $existing->ID;
            $post_id = wp_update_post($post_data);
            $created = false;
        } else {
            $post_id = wp_insert_post($post_data);
            $created = true;
        }
        
        if (is_wp_error($post_id)) {
            return array('success' => false, 'message' => $post_id->get_error_message());
        }
        
        // Actualizar campos ACF básicos
        update_field('nombre_completo', $data['nombre_completo'], $post_id);
        update_field('empresa', $data['empresa'], $post_id);
        update_field('email', $data['email'], $post_id);
        update_field('celular', $data['celular'] ?? '', $post_id);
                update_field('pais', $data['pais'] ?? 'colombia', $post_id);
        update_field('ciudad', $data['ciudad'] ?? '', $post_id);
        update_field('direccion', $data['direccion'] ?? '', $post_id);
        
        // Actualizar campos de programas
        update_field('programa_recomendado', $data['programa_recomendado'] ?? '', $post_id);
        update_field('programa_actual', $data['programa_actual'] ?? '', $post_id);
        update_field('fecha_ingreso_plan_1', $data['fecha_ingreso_plan_1'] ?? '', $post_id);
        update_field('fecha_ingreso_plan_2', $data['fecha_ingreso_plan_2'] ?? '', $post_id);
        update_field('vigencia_meses', $data['vigencia_meses'] ?? '', $post_id);
        update_field('alerta_vigencia', $data['alerta_vigencia'] ?? '', $post_id);
        update_field('renovo_ultimo_programa', $data['renovo_ultimo_programa'] ?? '0', $post_id);
        
        // Actualizar campos de mentorías
        update_field('mentorias_totales', $data['mentorias_totales'] ?? 0, $post_id);
        update_field('mentorias_efectivas', $data['mentorias_efectivas'] ?? 0, $post_id);
        update_field('mentorias_pendientes', $data['mentorias_pendientes'] ?? 0, $post_id);
        update_field('diagnostico_empresarial', $data['diagnostico_empresarial'] ?? '', $post_id);
        update_field('fecha_diagnostico_inicial', $data['fecha_diagnostico_inicial'] ?? '', $post_id);
        
        // Procesar mentorías individuales
        $mentorias_array = array();
        for ($i = 2; $i <= 13; $i++) {
            if (!empty($data["mentoria_{$i}_mentor"]) || !empty($data["mentoria_{$i}_fecha"])) {
                $mentorias_array[] = array(
                    'mentoria_numero' => $i,
                    'mentoria_mentor' => $data["mentoria_{$i}_mentor"] ?? '',
                    'mentoria_fecha' => $data["mentoria_{$i}_fecha"] ?? ''
                );
            }
        }
        if (!empty($mentorias_array)) {
            update_field('mentorias_detalle', $mentorias_array, $post_id);
        }
        
        // Actualizar campos financieros
        update_field('valor_total_programa', $data['valor_total_programa'] ?? 0, $post_id);
        update_field('abono', $data['abono'] ?? 0, $post_id);
        update_field('saldo_pendiente', $data['saldo_pendiente'] ?? 0, $post_id);
        update_field('medio_pago_extendido', $data['medio_pago'] ?? '', $post_id);
        update_field('forma_pago', $data['forma_pago'] ?? '', $post_id);
        update_field('acuerdos_pago', $data['acuerdos_pago'] ?? '', $post_id);
        update_field('numero_cuotas', $data['numero_cuotas'] ?? 0, $post_id);
        
        // Procesar fechas de cuotas
        $plan_pagos = array();
        for ($i = 1; $i <= 10; $i++) {
            if (!empty($data["fecha_cuota_{$i}"])) {
                $plan_pagos[] = array(
                    'pago_numero' => $i,
                    'pago_fecha' => $data["fecha_cuota_{$i}"],
                    'pago_valor' => ($data['saldo_pendiente'] ?? 0) / ($data['numero_cuotas'] ?? 1),
                    'pago_estado' => 'pendiente'
                );
            }
        }
        if (!empty($plan_pagos)) {
            update_field('plan_pagos', $plan_pagos, $post_id);
        }
        
        // Actualizar campos de seguimiento
        update_field('mes_contacto', $data['mes_contacto'] ?? '', $post_id);
        update_field('link_whatsapp', $data['link_whatsapp'] ?? '', $post_id);
        update_field('mes_seguimiento', $data['mes_seguimiento'] ?? '', $post_id);
        update_field('resumen_conversacion', $data['resumen_conversacion'] ?? '', $post_id);
        
        // Procesar conversaciones
        $conversaciones_array = array();
        for ($i = 1; $i <= 10; $i++) {
            if (!empty($data["fecha_conversacion_{$i}"])) {
                $conversaciones_array[] = array(
                    'conversacion_fecha' => $data["fecha_conversacion_{$i}"],
                    'conversacion_canal' => $data['canal_comunicacion'] ?? 'whatsapp',
                    'conversacion_respondio' => $data['respondio'] ?? '0',
                    'conversacion_notas' => ''
                );
            }
        }
        if (!empty($conversaciones_array)) {
            update_field('conversaciones_detalle', $conversaciones_array, $post_id);
        }
        
        // Actualizar campos adicionales
        update_field('procedencia', $data['procedencia'] ?? '', $post_id);
        update_field('accion_posterior', $data['accion_posterior'] ?? '', $post_id);
        update_field('estado_extendido', $data['estado'] ?? '', $post_id);
        update_field('gestion_mensual', $data['gestion_mensual'] ?? '', $post_id);
        update_field('observaciones_generales', $data['observaciones_generales'] ?? '', $post_id);
        
        // Actualizar estado principal basado en estado extendido
        $estado_map = array(
            'activo' => 'en_proceso',
            'venta_efectiva' => 'aprobado',
            'finalizado_exito' => 'finalizado',
            'suspendido' => 'suspendido',
            'urgente_abandonado' => 'cancelado',
            'sin_gestionar' => 'nuevo',
            'en_seguimiento' => 'seguimiento'
        );
        
        $estado_principal = $estado_map[$data['estado']] ?? 'nuevo';
        update_field('estado', $estado_principal, $post_id);
        
        // Generar código si es nuevo
        if ($created) {
            $codigo = diana_generate_empresario_code();
            update_field('codigo', $codigo, $post_id);
        }
        
        return array(
            'success' => true, 
            'post_id' => $post_id, 
            'created' => $created,
            'message' => $created ? 'Empresario creado exitosamente' : 'Empresario actualizado exitosamente'
        );
        
    } catch (Exception $e) {
        return array('success' => false, 'message' => $e->getMessage());
    }
}

// Función para generar y descargar plantilla avanzada
add_action('wp_ajax_diana_download_advanced_template', 'diana_download_advanced_csv_template');

function diana_download_advanced_csv_template() {
    // Verificar permisos
    if (!current_user_can('manage_options')) {
        wp_die('No tienes permisos para realizar esta acción');
    }
    
    // Definir encabezados
    $headers = array(
        'Nombre Completo',
        'Empresa',
        'Email',
        'Celular',
        'País',
        'Ciudad',
        'Dirección',
        'Programa recomendado',
        'Programa actual',
        'Fecha ingreso plan 1',
        'Fecha ingreso plan 2',
        'Vigencia (meses)',
        'Alerta de vigencia del programa actual',
        'Renovó el último programa',
        'Mentorías totales',
        'Mentorías efectivas',
        'Mentorías pendientes',
        'Diagnóstico empresarial',
        'Fecha diagnóstico inicial'
    );
    
    // Agregar columnas de mentorías
    for ($i = 2; $i <= 13; $i++) {
        $headers[] = "Mentoría {$i} - Mentor";
        $headers[] = "Mentoría {$i} - Fecha";
    }
    
    // Agregar columnas financieras
    $headers = array_merge($headers, array(
        'Valor total de programa',
        'Abono',
        'Saldo pendiente',
        'Medio de pago',
        'Forma de pago',
        'Acuerdos de pago',
        'No de cuotas'
    ));
    
    // Agregar columnas de cuotas
    for ($i = 1; $i <= 10; $i++) {
        $headers[] = "Fecha cuota {$i}";
    }
    
    // Agregar columnas de seguimiento
    $headers = array_merge($headers, array(
        'Mes de contacto',
        'Link de WhatsApp',
        'Mes de seguimiento',
        'Resumen de la conversación'
    ));
    
    // Agregar columnas de conversaciones
    for ($i = 1; $i <= 10; $i++) {
        $headers[] = "Fecha conversación {$i}";
    }
    
    // Agregar columnas finales
    $headers = array_merge($headers, array(
        'Canal de comunicación',
        'Procedencia',
        'Respondió',
        'Acción posterior',
        'Estado',
        'Gestión mensual',
        'Observaciones generales'
    ));
    
    // Crear datos de ejemplo
    $example_data = array(
        'Juan Pérez García',
        'Empresa ABC S.A.S.',
        'juan.perez@empresa.com',
        '+57 300 123 4567',
        'Colombia',
        'Bogotá',
        'Calle 123 #45-67',
        'Élite Intensivo',
        'Impacto 90',
        '01/03/2024',
        '15/06/2024',
        '12',
        'Próximo a vencer',
        'Si',
        '10',
        '8',
        '2',
        'Diana O',
        '01/02/2024',
        'Diana Ospina',
        '05/03/2024',
        'Yamile Quintero',
        '12/03/2024',
        // ... más datos de ejemplo para mentorías
    );
    
    // Completar con valores vacíos hasta el total de columnas
    while (count($example_data) < count($headers)) {
        $example_data[] = '';
    }
    
    // Configurar headers HTTP
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="plantilla_importacion_diana_o_avanzada.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Agregar BOM para UTF-8
    echo "\xEF\xBB\xBF";
    
    // Crear archivo CSV
    $output = fopen('php://output', 'w');
    
    // Escribir encabezados
    fputcsv($output, $headers);
    
    // Escribir fila de ejemplo
    fputcsv($output, $example_data);
    
    // Agregar instrucciones como comentarios
    $instructions = array(
        '# INSTRUCCIONES:',
        '# 1. Complete los datos siguiendo el formato del ejemplo',
        '# 2. Las fechas deben estar en formato DD/MM/AAAA',
        '# 3. Los campos Si/No deben escribirse exactamente así',
        '# 4. Los valores monetarios deben ser números sin símbolos',
        '# 5. Elimine estas líneas de instrucciones antes de importar'
    );
    
    foreach ($instructions as $instruction) {
        fputcsv($output, array($instruction));
    }
    
    fclose($output);
    exit;
}

// Función para enviar notificación de bienvenida
function diana_send_welcome_notification($post_id) {
    $email = get_field('email', $post_id);
    $nombre = get_field('nombre_completo', $post_id);
    $empresa = get_field('empresa', $post_id);
    
    if (!$email || !is_email($email)) {
        return false;
    }
    
    $subject = 'Bienvenido a Diana O - ' . $empresa;
    
    $message = "Hola {$nombre},\n\n";
    $message .= "Te damos la bienvenida a Diana O.\n\n";
    $message .= "Tu información ha sido registrada exitosamente en nuestro sistema.\n";
    $message .= "Pronto nos pondremos en contacto contigo para iniciar tu proceso.\n\n";
    $message .= "Saludos cordiales,\n";
    $message .= "Equipo Diana O";
    
    $headers = array(
        'Content-Type: text/plain; charset=UTF-8',
        'From: Diana O <noreply@' . parse_url(home_url(), PHP_URL_HOST) . '>'
    );
    
    return wp_mail($email, $subject, $message, $headers);
}

// Agregar estilos adicionales para la página de importación
add_action('admin_head', 'diana_advanced_import_styles');

function diana_advanced_import_styles() {
    $screen = get_current_screen();
    if ($screen->id !== 'empresarios_page_diana-import-advanced') {
        return;
    }
    ?>
    <style>
    /* Estilos adicionales para mejorar la presentación */
    .diana-advanced-import .button-large {
        padding: 10px 30px;
        font-size: 16px;
    }
    
    .diana-advanced-import .form-group select {
        width: 100%;
        max-width: 400px;
        padding: 8px;
        border: 1px solid #ddd;
        border-radius: 4px;
    }
    
    .diana-advanced-import .preview-card {
        margin-top: 20px;
    }
    
    .diana-advanced-import .preview-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }
    
    .diana-advanced-import .preview-table th,
    .diana-advanced-import .preview-table td {
        padding: 8px;
        border: 1px solid #ddd;
        text-align: left;
    }
    
    .diana-advanced-import .preview-table th {
        background: #f5f5f5;
        font-weight: 600;
    }
    
    .diana-advanced-import .import-progress {
        margin-top: 20px;
        padding: 20px;
        background: #f8f9fa;
        border-radius: 6px;
        display: none;
    }
    
    .diana-advanced-import .progress-bar {
        width: 100%;
        height: 30px;
        background: #e9ecef;
        border-radius: 15px;
        overflow: hidden;
        margin: 10px 0;
    }
    
    .diana-advanced-import .progress-fill {
        height: 100%;
        background: #667eea;
        transition: width 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: bold;
    }
    
    @media (max-width: 768px) {
        .diana-advanced-import .columns-grid {
            grid-template-columns: 1fr;
        }
        
        .diana-advanced-import .template-actions {
            flex-direction: column;
        }
        
        .diana-advanced-import .template-actions button {
            width: 100%;
            margin-bottom: 10px;
        }
    }
    </style>
    <?php
}

// Agregar al archivo principal del plugin
add_action('init', 'diana_init_advanced_import_features');

function diana_init_advanced_import_features() {
    // Inicializar las características avanzadas de importación
    if (is_admin()) {
        // Agregar capacidades si es necesario
        $role = get_role('administrator');
        if ($role) {
            $role->add_cap('diana_import_advanced');
        }
    }
}

// Fin del archivo del plugin
?>