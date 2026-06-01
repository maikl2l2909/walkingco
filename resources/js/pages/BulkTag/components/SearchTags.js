import React, {useCallback, useState, useEffect} from "react";
import {
  Autocomplete,
} from '@shopify/polaris'

function SearchTags({tags, onChangeParams, onChangeParamsWithoutTag, params}) {
  const deselectedOptions = tags;
  const [selectedOptions, setSelectedOptions] = useState([]);
  const [inputValue, setInputValue] = useState('');
  const [options, setOptions] = useState(deselectedOptions);
  const [currentTagName, setCurrentTagName] = useState('Search tags');
  
  const updateText = useCallback(
    (value) => {
      setInputValue(value);

      if (value === '') {
        setOptions(deselectedOptions);
        return;
      }
      const filterRegex = new RegExp(value, 'i');
      const resultOptions = deselectedOptions.filter((option) =>
        option.label.match(filterRegex),
      );
      setOptions(resultOptions);
    },
    [deselectedOptions],
  );
  
  const updateSelection = useCallback(
    (selected) => {
      const tagId = selected[0];
      if (params['tagId'] && tagId !== params['tagId']) { // on tag change reset filters
        onChangeParams({tagId: tagId, vendorId: null, departmentId: null, classId: null});
        onChangeParamsWithoutTag({tagId: tagId, vendorId: null, departmentId: null, classId: null});
      } else {
        onChangeParams({tagId});
        onChangeParamsWithoutTag({tagId});
      }
      setSelectedOptions(selected);
      setInputValue('');
      options.find((option) => {
        if (option.value === tagId) {
          setCurrentTagName(option.label);
        }
      });
    },
    [options, params],
  );
  
  useEffect(() => {
    setOptions(deselectedOptions);
  }, [deselectedOptions]);
  
  const textField = (
    <Autocomplete.TextField
      onChange={updateText}
      label="Select Tag:"
      value={inputValue}
      placeholder={currentTagName}
    />
  );
  
  return (
    <div id="bulk-tag-search" style={{height: '50px'}}>
      <Autocomplete
        options={options}
        selected={selectedOptions}
        onSelect={updateSelection}
        textField={textField}
      />
    </div>
  );
}

export default SearchTags;