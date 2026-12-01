import { useSyncExternalStore } from 'react';
import { operatorSnapshot,subscribeOperator } from './native';
export const useOperator=()=>useSyncExternalStore(subscribeOperator,operatorSnapshot,()=>null);
