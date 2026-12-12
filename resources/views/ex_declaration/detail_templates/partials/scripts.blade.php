@php
    $designerFieldsMap = [];
    foreach ($fields as $field) {
        $designerFieldsMap[$field->field_name] = [
            'field_name' => $field->field_name,
            'app_showe' => $field->app_showe,
            'app_showt' => $field->app_showt ?: ($field->app_showe ?: $field->field_name),
        ];
    }

    $designerConfig = [
        'isReadOnly' => $isReadOnly ?? false,
        'layoutKey' => 'detail_layout_config_' . $detailTemplate->detail_template_id,
        'saveUrl' => route('detail-template.save-layout', $detailTemplate->detail_template_id),
        'dbLayout' => $layoutConfig ?? [],
        'fieldsMap' => $designerFieldsMap,
        'resetConfirmMessage' => 'คุณแน่ใจหรือไม่ว่าต้องการล้างการจัดวางฟิลด์ทั้งหมดของแบบฟอร์มตารางรายการสินค้านี้?',
        'isRefreshed' => request()->has('refresh'),
    ];
@endphp
<script>
    window.__TEMPLATE_DESIGNER_CONFIG__ = @json($designerConfig);
</script>
@vite(['resources/js/ex_declaration/template-designer.js'])
