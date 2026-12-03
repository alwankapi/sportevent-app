
<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['status']));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['status']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>
<?php
  $labels = ['scheduled'=>'Terjadwal','live'=>'LIVE','break'=>'Istirahat','finished'=>'Selesai',
             'postponed'=>'Ditunda','cancelled'=>'Dibatalkan','suspended'=>'Dihentikan sementara'];
  $live = $status === 'live';
?>
<span <?php echo e($attributes->class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold',
  'bg-live text-white' => $live, 'bg-line-subtle text-midnight' => ! $live])); ?>>
  <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($live): ?>
    <span class="relative flex size-2" aria-hidden="true">
      <span class="absolute inline-flex size-full animate-ping rounded-full bg-white opacity-75"></span>
      <span class="relative inline-flex size-2 rounded-full bg-white"></span>
    </span>
  <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
  <?php echo e($labels[$status] ?? $status); ?>

</span>
<?php /**PATH /home/awank/Projects/sportevent-app/resources/views/components/match/status-badge.blade.php ENDPATH**/ ?>