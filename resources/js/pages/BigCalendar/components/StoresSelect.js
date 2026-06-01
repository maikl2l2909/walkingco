import React, {useState, useCallback, useEffect} from "react";
import {Select} from "@shopify/polaris";

function StoresSelect ({stores, currentEvent, setCurrentEvent, onChangeParams}) {
  
  const [selected, setSelected] = useState('');

  const handleSelectChange = useCallback((value) => {
    const storeId = +value;
    setSelected(storeId);
    onChangeParams({storeId});
    setCurrentEvent(currentEvent => {
      return {
        ...currentEvent,
        store_id: storeId
      }
    })
  }, [stores]);
  
  useEffect(() => {
    if (stores.length && !currentEvent.store_id.length)
    setCurrentEvent(currentEvent => {
      return {
        ...currentEvent,
        store_id: stores[0].value
      }
    });
  }, [stores]);
  
  return (
    <Select
      label="Stores"
      options={stores}
      onChange={handleSelectChange}
      value={selected}
    />
  );
}

export default StoresSelect;