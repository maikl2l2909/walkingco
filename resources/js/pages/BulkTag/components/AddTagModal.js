import React, {useCallback, useState, useEffect} from "react";
import {
  Modal, Select, TextField, Button
} from "@shopify/polaris";

function AddTagModal({handleChange, activator, active, tagGroups, tags, onChangeParams, createTag, createTagGroup, fetchTags}) {
  const [selectedTagGroup, setSelectedTagGroup] = useState('');
  const [name, setName] = useState('');
  const [url, setUrl] = useState('');
  const [nameTagGroup, setNameTagGroup] = useState('');
  const [errName, setErrName] = useState('');
  const [errUrl, setErrUrl] = useState('');
  
  const handleTagGroupChange = useCallback((value) => setSelectedTagGroup(value), []);
  const handleNameChange = useCallback((newValue) => {
    setName(newValue);
    setErrName('');
  }, []);
  const handleUrlChange = useCallback((newValue) => {
    setUrl(newValue);
    setErrUrl('');
  }, []);
  const handleNameTagGroupChange = useCallback(
    (newValue) => {
      setNameTagGroup(newValue);
    },[]);
  
  
  const save = () => {
    if (name.length && url.length) {
      const data = {
        tag_group_id: selectedTagGroup,
        name: name,
        url: url
      };
      createTag(data);
      handleChange();
      setName('');
      setUrl('');
    } else {
      if (!name.length) setErrName("Name Is Required");
      if (!url.length) setErrUrl("Url Is Required");
    }
    fetchTags();
  }
  
  const showNewTagGroupName = () => {
    document.getElementById('new-tag-group-name').style.display = 'flex';
  }
  
  const addNewTagGroupName = () => {
    const data = {
      name: nameTagGroup
    }
    createTagGroup(data);
    fetchTags();
    document.getElementById('new-tag-group-name').style.display = 'none';
  }
  
  useEffect(() => {
    if (tagGroups.length) {
      setSelectedTagGroup(tagGroups[0].value);
    }
    if (nameTagGroup.length) {
      tagGroups.find((tagGroup) => {
        if (tagGroup.label === nameTagGroup) {
          setSelectedTagGroup(tagGroup.value);
          setNameTagGroup('');
        }
      })
    }
    if (name.length) {
      tags.find((tag) => {
        if (tag.label === name) {
          const tagId = tag.value;
          onChangeParams({tagId});
        }
      });
    }
  }, [tagGroups]);
  
  return (
    <div className="add-tag-modal" style={{height: '700px'}}>
      <Modal
        activator={activator}
        open={active}
        onClose={handleChange}
        title="Add New Tag:"
        primaryAction={{
          content: 'SAVE',
          onAction: save,
        }}
      >
        <Modal.Section>
          <div className="tag-group-select">
            <Select
              label="Select Tag Group:"
              options={tagGroups}
              onChange={handleTagGroupChange}
              value={selectedTagGroup}
            />
            <Button onClick={showNewTagGroupName}>
              + add new
            </Button>
          </div>
          <div id="new-tag-group-name">
            <TextField
              label="Tag Group Name"
              value={nameTagGroup}
              onChange={handleNameTagGroupChange}
              autoComplete="off"
            />
            <Button onClick={addNewTagGroupName}>
              Save Tag Group
            </Button>
          </div>
          <div className="tag-group-name">
            <TextField
              label="Tag Name"
              value={name}
              onChange={handleNameChange}
              autoComplete="off"
              error={errName}
            />
          </div>
          <div className="tag-group-url">
            <TextField
              label="Tag Url"
              value={url}
              onChange={handleUrlChange}
              autoComplete="off"
              error={errUrl}
            />
          </div>
        </Modal.Section>
      </Modal>
    </div>
  );
}

export default AddTagModal;