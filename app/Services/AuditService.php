<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\DB;
final class AuditService {
    public function append(User $actor, string $event, string $entity, int $id, ?array $before, ?array $after, ?string $reason=null): void {
        DB::table('audit_logs')->insert(['actor_id'=>$actor->id,'actor_snapshot'=>$actor->name,'event'=>$event,'entity_type'=>$entity,'entity_id'=>$id,'before_data'=>$before===null?null:json_encode($before,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),'after_data'=>$after===null?null:json_encode($after,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),'reason'=>$reason,'created_at'=>now()]);
    }
}
