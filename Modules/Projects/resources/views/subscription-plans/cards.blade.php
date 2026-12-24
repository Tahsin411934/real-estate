        <div class="onboarding-plans" data-plan-cards>
            @forelse($plans as $plan)
                @php($free=(int)$plan->duration_months===1 && (int)$plan->monthly_amount_minor===0)
                <label class="onboarding-plan">
                    <input type="radio" name="plan_id" value="{{ $plan->id }}" class="onboarding-plan-radio" data-plan-option data-plan-amount="{{ number_format($plan->monthly_amount_minor/100,2,'.','') }}" data-plan-free="{{ $free ? '1' : '0' }}" data-plan-name="{{ $plan->name }}" data-plan-price="{{ $free ? 'Free for 1 month' : 'BDT '.number_format($plan->monthly_amount_minor/100,2).' / month' }}" aria-labelledby="plan-name-{{ $plan->id }}" aria-describedby="plan-price-{{ $plan->id }}" required @checked((string)old('plan_id', $selectedPlanId ?? null)===(string)$plan->id)>
                    <span class="onboarding-plan-body">
                        <span class="onboarding-plan-top"><span class="onboarding-plan-name" id="plan-name-{{ $plan->id }}">{{ $plan->name }}</span><span class="onboarding-plan-check" aria-hidden="true"><i class="fa-solid fa-check"></i></span></span>
                        <span class="onboarding-plan-price" id="plan-price-{{ $plan->id }}">@if($free)Free<small>for 1 month</small>@else<span>BDT</span> {{ number_format($plan->monthly_amount_minor/100,2) }}<small>/ month</small>@endif</span>
                        <span class="onboarding-plan-divider"></span>
                        <span class="onboarding-feature-list" role="list">
                            @forelse(json_decode($plan->features ?? '[]',true,512,JSON_THROW_ON_ERROR) as $feature)
                                <span role="listitem"><i class="fa-solid fa-check" aria-hidden="true"></i><span>{{ $feature }}</span></span>
                            @empty
                                <span class="onboarding-no-features">No features specified for this plan.</span>
                            @endforelse
                        </span>
                        <span class="onboarding-plan-select"><span data-plan-unselected>Select plan</span><span data-plan-selected>Selected plan</span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
                    </span>
                </label>
            @empty
                <div class="onboarding-empty"><i class="fa-solid fa-layer-group" aria-hidden="true"></i><h3>No active subscription plans</h3><p>Add a plan to start onboarding your first project.</p><a class="btn-primary" href="{{ route('platform.plans.create') }}">Add subscription plan</a></div>
            @endforelse
        </div>
